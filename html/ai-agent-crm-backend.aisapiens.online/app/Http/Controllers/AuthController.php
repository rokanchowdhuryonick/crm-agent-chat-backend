<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Auth;
use App\Events\UserCreated;

class AuthController extends Controller
{
    // ✅ CUSTOMER API: Register
    public function register(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => 'customer',
        ]);

        // Dispatch the UserCreated event
        event(new UserCreated($user));

        $token = JWTAuth::fromUser($user);

        return response()->json([
            'message' => 'Registration successful',
            'user'    => $user,
            'token'   => $token,
        ], 201);
    }

    // ✅ CUSTOMER API: Login
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if (!$token = JWTAuth::attempt($credentials)) {
            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        return response()->json([
            'message' => 'Login successful',
            'token'   => $token,
            'user'    => JWTAuth::user(),
        ]);
    }

    // ✅ CUSTOMER API: Logout
    public function logout()
    {
        JWTAuth::invalidate(JWTAuth::getToken());
        return response()->json(['message' => 'Logged out successfully']);
    }

    // ✅ CUSTOMER API: Get Authenticated User
    public function user()
    {
        return response()->json(JWTAuth::user());
    }

    // ✅ CUSTOMER API: Refresh Token
    public function refresh()
    {
        return response()->json([
            'token' => JWTAuth::refresh(),
        ]);
    }

    // ✅ ADMIN/AGENT: Show Login Form (Laravel View)
    public function showLoginForm()
    {
        return view('auth.login');
    }

    // ✅ ADMIN/AGENT: Process Login (Laravel Session)
    public function adminAgentLogin(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials)) {
            return redirect()->route('dashboard');
        }

        return back()->withErrors(['email' => 'Invalid credentials']);
    }

    // ✅ ADMIN/AGENT: Logout (Session)
    public function adminAgentLogout()
    {
        Auth::logout();
        return redirect()->route('login');
    }

    // ✅ ADMIN/AGENT: Get Authenticated User (Session)
    public function adminAgentUser()
    {
        return response()->json(Auth::user());
    }

    // ✅ ADMIN/AGENT: Refresh Token (Session)
    public function adminAgentRefresh()
    {
        return response()->json([
            'token' => Auth::refresh(),
        ]);
    }

    // ✅ ADMIN/AGENT: Create Agent
    public function createAgent(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role'     => 'required|in:agent,admin',
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => $request->role,
        ]);

        return redirect()->route('agents.list')->with('success', 'User created successfully');
    }

    // ✅ ADMIN/AGENT: Delete Agent
    public function deleteAgent(Request $request, $id)
    {
        $agent = User::findOrFail($id);
        $agent->delete();
        return redirect()->route('dashboard')->with('success', 'Agent deleted successfully');
    }

    // ✅ ADMIN/AGENT: Get All Agents
    public function getAllAgents()
    {
        $agents = User::where('role', 'agent')->get();
        return response()->json($agents);
    }

    // ✅ ADMIN/AGENT: Get All Customers
    public function getAllCustomers()
    {
        $customers = User::where('role', 'customer')->get();
        return response()->json($customers);
    }

    // ✅ ADMIN/AGENT: Get All Users
    public function getAllUsers()
    {
        $users = User::all();
        return response()->json($users);
    }

    // ✅ ADMIN/AGENT: Get All Agents
    public function listAgents()
    {
        $agents = User::where('role', 'agent')->get();
        return view('auth.agents', compact('agents'));
    }

    // ✅ ADMIN/AGENT: Show Agent
    public function showAgent($id)
    {
        $agent = User::findOrFail($id);
        return view('auth.show-agent', compact('agent'));
    }

    // ✅ ADMIN/AGENT: Profile
    public function profile()
    {
        $user = Auth::user();
        return view('auth.profile', compact('user'));
    }

    // ✅ ADMIN/AGENT: Edit Agent
    public function editAgent($id)
    {
        $agent = User::findOrFail($id);
        return view('agents.edit', compact('agent'));
    }

    // ✅ ADMIN/AGENT: Update Agent
    public function updateAgent(Request $request, $id)
    {
        $agent = User::findOrFail($id);
        $agent->update($request->all());
        return redirect()->route('agents.list')->with('success', 'Agent updated successfully');
    }
    
    

}
