<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\ApiAccessToken;
use Illuminate\Http\Request;
class ApiTokenAdminController extends Controller { public function index(){return view('admin.api-tokens.index',['tokens'=>ApiAccessToken::with('user')->latest()->paginate(30)]);} public function revoke(ApiAccessToken $token){$token->delete();return back()->with('success','Đã thu hồi API token.');} }
