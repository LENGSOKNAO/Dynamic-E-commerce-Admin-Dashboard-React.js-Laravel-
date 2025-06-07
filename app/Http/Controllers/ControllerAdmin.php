<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class ControllerAdmin extends Controller
{
    public function me(Request $request)
    {
        return response()->json(['admin' => $request->user()], 200);
    }
    // Register function
    public function register(Request $request)
    {
        // Validate the incoming request
        $request->validate([
            'user' => 'required|string|max:255|unique:admin,user',
            'email' => 'required|string|email|max:255|unique:admin,email',
            'phone' => 'required|string|max:15',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // Create new admin
        $admin = Admin::create([
            'user' => $request->user,
            'email' => $request->email,
            'phone' => $request->phone,
            'status' => 'active', // Default status
            'password' => Hash::make($request->password),
        ]);

        // Generate token for API
        $token = $admin->createToken('admin-token')->plainTextToken;

        return response()->json([
            'message' => 'Admin registered successfully',
            'admin' => $admin,
            'token' => $token
        ], 201);
    }
    // Login function
    public function login(Request $request)
    {
        // Validate the incoming request
        $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        // Attempt to log in
        if (Auth::guard('admin')->attempt(['email' => $request->email, 'password' => $request->password])) {
            $admin = Auth::guard('admin')->user();
            $token = $admin->createToken('admin-token')->plainTextToken;

            return response()->json([
                'message' => 'Login successful',
                'admin' => $admin,
                'token' => $token
            ], 200);
        }

        return response()->json([
            'message' => 'Invalid credentials'
        ], 401);
    }
    // Logout function
    public function logout(Request $request)
    {
        // Revoke the current token
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout successful'
        ], 200);
    }
}
