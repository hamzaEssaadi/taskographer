<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the profile edit page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile', [
            'employee' => $request->user()->employee,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $rules = [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['nullable', 'required_with:password_confirmation', 'string', 'min:8', 'confirmed'],
        ];

        if ($user->employee) {
            $rules += [
                'phone' => ['required', 'string', 'max:50'],
                'job_title' => ['required', 'string', 'max:255'],
            ];
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($validated, $user) {
            $userData = [
                'name' => $validated['full_name'],
                'email' => $validated['email'],
            ];

            if (! empty($validated['password'])) {
                $userData['password'] = $validated['password'];
            }

            $user->update($userData);

            $user->employee?->update([
                'full_name' => $validated['full_name'],
                'phone' => $validated['phone'],
                'job_title' => $validated['job_title'],
            ]);
        });

        return back()->with('success', 'Profile updated.');
    }
}
