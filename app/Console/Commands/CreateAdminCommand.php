<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'libra:create-admin
                            {--name= : Full name of the administrator}
                            {--username= : Unique username for the administrator}
                            {--access-code= : Access code (minimum 8 characters)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new Libra Desk Administrator account';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Libra Desk — Administrator Account Provisioning');

        $name = $this->option('name') ?? $this->ask('Administrator Full Name');
        $username = $this->option('username') ?? $this->ask('Administrator Username');
        $accessCodeOption = $this->option('access-code');

        if ($accessCodeOption !== null) {
            $accessCode = $accessCodeOption;
            $accessCodeConfirmation = $accessCodeOption;
        } else {
            $accessCode = $this->secret('Access Code (minimum 8 characters)');
            $accessCodeConfirmation = $this->secret('Confirm Access Code');
        }

        $validator = Validator::make([
            'name' => is_string($name) ? trim($name) : $name,
            'username' => is_string($username) ? trim($username) : $username,
            'access_code' => $accessCode,
            'access_code_confirmation' => $accessCodeConfirmation,
        ], [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9._-]+$/', 'unique:users,username'],
            'access_code' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ], [
            'username.regex' => 'Username may only contain letters, numbers, dots, underscores, and hyphens.',
            'username.unique' => 'That username already exists in the database.',
            'access_code.min' => 'The Access Code must be at least 8 characters long.',
            'access_code.confirmed' => 'The Access Code confirmation does not match.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $validated = $validator->validated();

        $admin = new User;
        $admin->name = $validated['name'];
        $admin->username = $validated['username'];
        $admin->password = Hash::make($validated['access_code']);
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        $this->newLine();
        $this->info('Administrator account created successfully.');
        $this->table(
            ['ID', 'Full Name', 'Username', 'Role'],
            [[$admin->id, $admin->name, $admin->username, $admin->role]]
        );

        return self::SUCCESS;
    }
}
