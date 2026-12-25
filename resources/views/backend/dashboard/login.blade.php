@php
$settings=\App\Models\General_setting::where('id',1)->first();
@endphp
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="Sign in to the {{ $settings->site_name }} admin panel.">


        <title>Admin Login | More Than Giftz</title>
        @include('partials.favicon')

        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Source+Sans+Pro:wght@400;600;700&display=optional" rel="stylesheet" media="print" onload="this.onload=null;this.media='all'">
        {{-- Speed: only the rules this page uses, inside the page; it needs no scripts --}}
        <style>{!! \App\Support\InlineCss::of(['assets/css/admin-login.css', 'assets/css/admin-fixes.css']) !!}</style>
    </head>
    <body>

        <div class="account-pages"></div>
        <div class="clearfix"></div>
        <div class="wrapper-page" role="main">
            <div class=" card-box">
            <div class="panel-heading"> 
                <h3 class="text-center"> Sign In to <br><strong class="text-custom" style="color:#1f6fb0;">{{$settings->site_name}}</strong> </h3>
            </div> 

            @if(Session::has('success'))
                                                <div class="alert alert-success" id="msg" role="alert"> {{ Session::get('success') }}</div>
            @endif
            @if(Session::has('error'))
                                                <div class="alert alert-danger" id="msg" role="alert"> {{ Session::get('error') }}</div>
            @endif
            <div class="panel-body">
         
                <form action="{{ route('doadminlogin') }}" method="post" class="form-horizontal" enctype="multipart/form-data">
                                                       {{ csrf_field() }}
                
                <div class="form-group ">
                    <div class="col-xs-12">
                        <input class="form-control" type="text" required="" name="email" placeholder="Username" aria-label="Username" autocomplete="username">
                    </div>
                </div>

                <div class="form-group">
                    <div class="col-xs-12">
                        <input class="form-control" type="password" required="" name="password" placeholder="Password" aria-label="Password" autocomplete="current-password">
                    </div>
                </div>

                <div class="form-group ">
                    <div class="col-xs-12">
                        <div class="checkbox checkbox-primary">
                            <input id="checkbox-signup" type="checkbox">
                            <label for="checkbox-signup">
                                Remember me
                            </label>
                        </div>
                        
                    </div>
                </div>
                
                <div class="form-group text-center m-t-40">
                    <div class="col-xs-12">
                        <button class="btn btn-info btn-block text-uppercase waves-effect waves-light" type="submit">Log In</button>
                    </div>
                </div>

               {{--  <div class="form-group m-t-30 m-b-0">
                    <div class="col-sm-12">
                        <a href="page-recoverpw.html" class="text-dark"><i class="fa fa-lock m-r-5"></i> Forgot your password?</a>
                    </div>
                </div> --}}
            </form> 
            
            </div>   
            </div>                              
                <div class="row">
                <div class="col-sm-12 text-center">
                    {{-- <p>Don't have an account? <a href="page-register.html" class="text-primary m-l-5"><b>Sign Up</b></a></p> --}}
                        
                    </div>
            </div>
            
        </div>

    </body>
</html>