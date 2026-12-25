<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Shipping;
use App\Models\Admin;
use App\Models\AdminRole;
use App\Models\Midocean_product;
use App\Models\Searchproduct;
use DB;
use Illuminate\Support\Facades\Redirect;
use Session;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use App\Services\GoogleAnalytics as LaravelGoogleAnalytics;
use Spatie\Analytics\Period;

class AdminController extends Controller
{
  /** Staff accounts (every admin that is not a Super Admin) and their roles */
  public function adminusers(Request $request)
  {
    $users=$this->staff()->with('adminRole')->orderBy('name')->get();
    $superadmins=Admin::where('role','superadmin')->orderBy('name')->get(['id','name','email']);
    $roles=AdminRole::orderBy('name')->get();

    return view('backend.users.list',compact('users','superadmins','roles'));
  }

  public function add(Request $request)
  {
    $data=$this->validated($request,null);
    $item=new Admin;
    $item->name=$data['name'];
    $item->email=$data['email'];
    $item->password=Hash::make($data['password']);
    $item->role='staff';
    $item->role_id=$data['role_id'];
    $item->save();

    return $this->saved($request,'User added.');
  }

  public function find(Request $request)
  {
    $item=$this->staff()->findOrFail((int)$request->id);

    return $item->only(['id','name','email','role_id']);
  }

  public function update(Request $request)
  {
    $item=$this->staff()->findOrFail((int)$request->id);
    $data=$this->validated($request,$item);
    $item->name=$data['name'];
    $item->email=$data['email'];
    if(!empty($data['role_id']))
    {
      $item->role_id=$data['role_id'];
      $item->role=$item->role ?: 'staff';
    }
    // Only change the password when a new one was entered
    if(!empty($data['password']))
    {
      $item->password=Hash::make($data['password']);
    }
    $item->save();

    return $this->saved($request,'User updated.');
  }

  public function delete(Request $request)
  {
    $this->staff()->findOrFail((int)$request->id)->delete();

    return $this->saved($request,'User deleted.');
  }

  /** Super Admin accounts are never listed, changed or deleted from the Users page */
  private function staff()
  {
    return Admin::where(function ($q) { $q->where('role','!=','superadmin')->orWhereNull('role'); });
  }

  private function validated(Request $request, ?Admin $item)
  {
    return $request->validate([
      'name' => 'required|string|max:100',
      'email' => ['required','email','max:190',Rule::unique('admins','email')->ignore($item ? $item->id : null)],
      'password' => [$item ? 'nullable' : 'required','string','min:8','max:100'],
      // Accounts from before roles existed may stay on their old permissions
      'role_id' => [$item && !$item->role_id ? 'nullable' : 'required','integer',Rule::exists('admin_roles','id')],
    ],[
      'email.unique' => 'Another admin already uses this email.',
      'role_id.required' => 'Choose a role.',
    ]);
  }

  private function saved(Request $request, $message)
  {
    $request->session()->flash('success',$message);

    return response()->json(['message' => $message]);
  }


    public function dashboard(Request $request)
    {
      // Google Analytics answers slowly: its numbers are kept for 15 minutes
      $ga=function ($name, $query) { return \Illuminate\Support\Facades\Cache::remember('admin_ga_'.$name, 900, function () use ($query) { return ga_safe($query); }); };
      $user=$ga('users', function () { return LaravelGoogleAnalytics::getTotalUsersByDate(Period::days(7)); });
      $country=$ga('countries', function () { return LaravelGoogleAnalytics::getTotalUsersByCountry(Period::days(7)); });
      $newandreturningusers=$ga('returning', function () { return LaravelGoogleAnalytics::getTotalNewAndReturningUsers(Period::days(7)); });
      $most_views_page=$ga('pages', function () { return LaravelGoogleAnalytics::getMostViewsByPage(Period::days(7), 20); });
      
      if(!empty( $newandreturningusers[0]['totalUsers']))
      {
        $newuser= $newandreturningusers[0]['totalUsers'];  
      }
      else
      {
        $newuser=0;
      }
      if(!empty( $newandreturningusers[1]['totalUsers']))
      {
        $returninguser= $newandreturningusers[1]['totalUsers'];
      }
      else
      {
        $returninguser=0;
      }
      return view('backend.dashboard.dashboard',compact('user','newuser','returninguser','country','most_views_page'));
    }



    public function login(Request $request)
    {
      // Already logged in: go straight to the dashboard
      if(session()->has('admin_id'))
      {
        return Redirect::to('dashboard');
      }

      return view('backend.dashboard.login');
    }

    public function doadminlogin(Request $request)
    {
      $admins=Admin::where('email',$request->email)->first();
      if(!empty($admins) && !empty($request->password) && Hash::check($request->password, $admins->password))
      {
            $request->session()->regenerate();
            Session::put('admin_email', $admins->email);
            Session::put('admin_id', $admins->id);
            Session::put('role', $admins->role);
            Session::put('pcat', $admins->parentcategory);
            return Redirect::to('dashboard');
      } 
      else
      {
            $request->session()->flash('error','Invalid Details !'); 
            return Redirect::to('admin');
      }  
     // return view('backend.dashboard.login');
    }

    public function adminlogout(Request $request)
    {
         session()->forget('admin_email');
          session()->forget('admin_id');
           session()->forget('role');
           session()->forget('pcat');
           $request->session()->flash('success','Logged Out  !'); 
           return Redirect::to('admin');
    }

    public function search_monthly(Request $request)
    {
      $search=Searchproduct::whereMonth('created_at', Carbon::now()->month)->get()->unique('search_name')->paginate(10);
      return view('backend.dashboard.search',compact('search'));
    }

     public function search_yearly(Request $request)
    {
      $search=Searchproduct::whereYear('created_at', Carbon::now()->year)->get()->unique('search_name')->paginate(10);
      return view('backend.dashboard.search',compact('search'));
    }
}    
