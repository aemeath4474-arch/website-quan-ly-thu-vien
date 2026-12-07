<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
class AuditController extends Controller { public function index(Request $request){$logs=AuditLog::with('user')->when($request->filled('action'),fn($q)=>$q->where('action','like','%'.$request->action.'%'))->latest()->paginate(50)->withQueryString();return view('admin.audit.index',compact('logs'));} }
