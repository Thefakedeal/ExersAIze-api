<?php

namespace App\Console\Commands;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

#[Signature('users:create-superuser
    {name? : The superuser name}
    {email? : The superuser email address}
    {password? : The superuser password (prompted securely when omitted)}')]
#[Description('Create a superuser with the superuser role and all permissions')]
class CreateSuperuser extends Command
{
    public function __construct(private PermissionRegistrar $permissionRegistrar)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = $this->resolveArgument('name') ?? (string) $this->ask('Name');
        $email = $this->resolveArgument('email') ?? (string) $this->ask('Email');
        $password = $this->resolveArgument('password') ?? (string) $this->secret('Password');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255'],
                'password' => ['required', 'string', Password::defaults()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $existingUser = User::query()->where('email', $email)->first();

        if ($existingUser) {
            if (! $existingUser->isSuperuser()) {
                $this->error("A user with email [{$email}] already exists. No changes were made.");

                return self::FAILURE;
            }

            $this->ensureSuperuserRoleHasAllPermissions();

            $this->info("User [{$email}] is already a superuser.");

            return self::SUCCESS;
        }

        DB::transaction(function () use ($name, $email, $password): void {
            $this->ensureSuperuserRoleHasAllPermissions();

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
            ]);

            $user->assignRole(RoleName::Superuser);
        });

        $this->info("Superuser [{$email}] created successfully.");

        return self::SUCCESS;
    }

    /**
     * Ensure the superuser role exists and has every current permission.
     */
    private function ensureSuperuserRoleHasAllPermissions(): void
    {
        $role = Role::findOrCreate(RoleName::Superuser);

        $role->syncPermissions(
            Permission::query()
                ->where('guard_name', $role->guard_name)
                ->get(),
        );

        $this->permissionRegistrar->forgetCachedPermissions();
    }

    /**
     * Resolve a string argument, or return null when it was omitted.
     */
    private function resolveArgument(string $name): ?string
    {
        $value = $this->argument($name);

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return $name === 'password' ? $value : trim($value);
    }
}
