<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Rules\Phone;
use App\Support\ImageStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(private ImageStore $images) {}

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        $input['phone'] = Phone::normalize($input['phone'] ?? null);

        Validator::make($input, [
            ...$this->profileRules(),
            'phone' => $this->phoneRules(),
            'photo' => $this->photoRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        $photo = $input['photo'] ?? null;

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
            'phone' => $input['phone'],
            'photo' => $photo instanceof UploadedFile ? $this->images->store($photo, ImageStore::PHOTO) : null,
            // Language picked on the login/register screen, if any
            'locale' => session('locale'),
        ]);
    }
}
