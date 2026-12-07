<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class PermissionMiddleware {
 public function handle(Request $request,Closure $next,string $permission): Response {
  $user=$request->user(); if(!$user) abort(401); if($user->role==='admin') return $next($request);
  $allowed=$user->roles()->whereHas('permissions',fn($q)=>$q->where('permissions.name',$permission))->exists(); abort_unless($allowed,403,'Bạn không có quyền thực hiện thao tác này.'); return $next($request);
 }
}
