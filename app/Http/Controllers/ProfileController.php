<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityLogger;
use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function update(UpdateProfileRequest $request)
    {
        $user = $request->user();
        $validated = $request->validated();

        $updateData = [
            'name' => trim($validated['name']),
        ];

        $passwordChanged = false;
        if (!empty($validated['new_password'])) {
            $updateData['password'] = Hash::make($validated['new_password']);
            $passwordChanged = true;
        }

        $user->update($updateData);

        $description = $passwordChanged
            ? 'Memperbarui nama lengkap dan password akun sendiri'
            : 'Memperbarui nama lengkap akun sendiri';
        ActivityLogger::log('updated', $user, $description);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $passwordChanged
                    ? 'Profile and password updated successfully.'
                    : 'Profile updated successfully.',
                'user' => [
                    'name' => $user->name,
                ],
            ]);
        }

        return redirect()->back()->with('success', 'Profile updated successfully.');
    }
}
