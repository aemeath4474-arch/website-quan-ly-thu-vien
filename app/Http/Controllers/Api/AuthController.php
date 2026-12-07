<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create($data);

        return response()->json([
            'message' => 'Đăng ký thành công',
            'user' => $user->only([
                'id', 'name', 'email', 'phone'
            ]),
        ], 201, [], JSON_UNESCAPED_UNICODE);
    }
    public function login(Request $request)
{
    $request->validate([
        'email' => 'required|email',
        'password' => 'required|string',
    ]);

    $user = User::where('email', $request->email)->first();

    if (!$user || !Hash::check($request->password, $user->password)) {
        return response()->json([
            'message' => 'Email hoặc mật khẩu không chính xác'
        ], 401);
    }

    if ($user->status !== 'active') {
        return response()->json([
            'message' => 'Tài khoản đã bị khóa'
        ], 403);
    }

    $token = $user->createToken('mobile-app')->plainTextToken;

    return response()->json([
        'message' => 'Đăng nhập thành công',
        'token' => $token,
        'token_type' => 'Bearer',
        'user' => $user->only([
            'id', 'name', 'email', 'phone', 'role'
        ]),
    ], 200, [], JSON_UNESCAPED_UNICODE);
}
public function profile(Request $request)
{
    $user = $request->user();

    return response()->json([
        'message' => 'Lấy thông tin thành công',
        'user' => $user->only([
            'id',
            'name',
            'email',
            'phone',
            'role'
        ])
    ], 200, [], JSON_UNESCAPED_UNICODE);
}
public function logout(Request $request)
{
    $request->user()->currentAccessToken()->delete();

    return response()->json([
        'message' => 'Đăng xuất thành công'
    ], 200, [], JSON_UNESCAPED_UNICODE);
}
}
