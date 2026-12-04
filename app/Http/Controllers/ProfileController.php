<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->merge(['phone' => User::normalizePhone($request->input('phone'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^\+?[0-9]{10,15}$/', Rule::unique('users', 'phone')->ignore($request->user()->id)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ], ['phone.regex' => 'Enter a valid mobile number (10 to 15 digits).', 'phone.unique' => 'This mobile number is already registered.']);

        $user = $request->user();
        $oldPhoto = $user->photo_path;

        $user->name = $data['name'];
        $user->phone = $data['phone'];

        if ($request->hasFile('photo')) {
            $user->photo_path = $request->file('photo')->store('avatars', 'local');
        } elseif ($request->boolean('remove_photo')) {
            $user->photo_path = null;
        }

        $user->save();

        if ($oldPhoto !== null && $oldPhoto !== $user->photo_path) {
            Storage::disk('local')->delete($oldPhoto);
        }

        $this->renameLinkedMembers($user);

        return redirect()->route('profile.edit')->with('status', 'Profile saved.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update(['password' => $data['password']]);

        return redirect()->route('profile.edit')->with('status', 'Password changed.');
    }

    /**
     * Keep the name shown in groups in step with the profile, except where it would clash with someone already there.
     */
    private function renameLinkedMembers($user): void
    {
        foreach ($user->members()->get() as $member) {
            $taken = $member->expenseGroup->members()
                ->where('id', '!=', $member->id)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($user->name)])
                ->exists();

            if (! $taken) {
                $member->update(['name' => $user->name]);
            }
        }
    }
}
