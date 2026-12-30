@if(Session::has('role'))

@else

<script>

window.location.href = "{{url('/admin')}}";</script>

</script>   

@endif
@extends('layouts.app')



@section('content')



	 <!-- ============================================================== -->

            <!-- Start right Content here -->

            <!-- ============================================================== -->                      

            <div class="content-page">

                <!-- Start content -->

                <div class="content">

                    <div class="container">



                        <!-- Page-Title -->

                        <div class="row">

                            <div class="col-sm-12">

                                <div class="btn-group pull-right m-t-15">

                                    <a href="{{url('add-categories')}}"> <button type="button" class="btn btn-info waves-effect waves-light">Add New Category</button></a>

                                  

                                </div>



                                <h4 class="page-title">All Categories</h4>

                                <ol class="breadcrumb">

                                    

                                </ol>

                            </div>

                        </div>

                        

                        <div class="row">

                        	<div class="col-lg-12">

                        		<div class="card-box">

                                <form method="POST" action="{{url('listcategory')}}" >  {{ csrf_field() }}
                                <div class="row">
                                    <div class="col-lg-8"></div>
                                  <div class="col-lg-3">
                                    <p style="float: right;margin: 0;">
                                      <input  type="search" id="post-search-input" name="search" value="" style="float: left;margin: 0 4px 0 0;border:1px solid #E3E3E3" class="form-control" placeholder="Search Category">
                                    </p>
                                  </div>
                                  <div class="col-lg-1"> 
                                    <input type="submit" id="search-submit" class="btn btn-primary" value="Search">
                                  </div>
                                </div></form> <br>

                        			<div class="table-responsive">

                                        <table class="table table-actions-bar">

                                            <thead>

                                                <tr>

                                                    <th>Category Image</th>

                                                    <th>Name / Product Count</th>

                                                    <th>Featured</th>

                                                    <th title="Product section on the home page (at most 3)">Home Section <small class="text-muted">(max 3)</small></th>
                                                     <th>Active</th>
                                                     
                                                    <th>Ranking</th>

                                                    <th style="min-width: 80px;">Action</th>

                                                </tr>

                                            </thead>



                                            <tbody> 

                                                @if(count($items_array)>0)

                                                @php $productCounts=\App\Models\Product::selectRaw('`category`+0 as k, count(*) as n')->groupBy('k')->pluck('n','k'); @endphp
                                                @foreach($items_array as $items)
                                                  @php
                                                    $product_count=$productCounts[$items->id] ?? 0;
                                                  @endphp
                                                <tr>
                                                    <td>
                                                        @php $catPicture=App\Models\Category::pictureUrl($items->id, $items->image1); @endphp
                                                        @if($catPicture)
                                                        <img  src="{{ $catPicture }}" class=" img-rounded" style="width:80px;"> 
                                                        @else
                                                        No Image Uploaded
                                                        @endif
                                                    </td>

                                                    
                                                    <td>{{$items->catname}} 
                                                    	/&nbsp;<span class="label label-pink">{{$product_count}}</span>
                                                    </td>

                                                    <td>
                                                      <input type="checkbox" id="featured" class="featured" name="featured"  value="{{$items->slug}}" @if($items->featured=="online") checked="" @endif data-plugin="switchery" data-color="#81C868" data-size="small"/>    
                                                    </td>

                                                    <td>
                                                      <input type="checkbox" class="home-section" value="{{$items->slug}}" @if(($items->home_section ?? '')=="online") checked="" @endif data-plugin="switchery" data-color="#c78113" data-size="small"/>
                                                    </td>

                                                    <td>
                                                       <input type="checkbox" id="active" class="active" name="active"  value="{{$items->slug}}" @if($items->is_active=="online") checked="" @endif data-plugin="switchery" data-color="#81C868" data-size="small"/>
                                                    </td>
                                                    
                                                    <td>{{$items->ranking}}</td>

                                                     <td>

                                                        <a href="{{url('edit-categories/'.$items->slug)}}"  class="table-action-btn"><i class="md md-edit"></i></a>

                                                        <a href="{{url('deletecategory/'.$items->id)}}" class="table-action-btn"><i class="md md-close"></i></a>

                                                    </td>

                                                </tr>

                                                @endforeach

                                                 @else

                                                <tr>
                                                    <td> No Catgory Found!</td>
                                                </tr>

                                        @endif

                                            </tbody>

                                        </table>
                                       
                                      
                                    </div>

                        		</div>

                                

                            </div> <!-- end col -->



                            

                        </div>



                        

                        

                        



                    </div> <!-- container -->

                               

                </div> <!-- content -->



                



            </div>



            

            

            <!-- ============================================================== -->

            <!-- End Right content here -->

            <!-- ============================================================== -->


@push('custom-scripts')

<script>
    // Home Section: a category's product carousel on the home page. At most 3 can be on; the server checks too.
    $(document).on('change', '.home-section', function() {
        var box = this;
        var status = box.checked ? 'online' : 'offline';
        if (box.checked && $('.home-section:checked').length > 3) {
            alert('Only 3 categories can be shown on the home page. Switch one off first.');
            setSwitch(box, false);
            return;
        }
        $.ajax({
            url: "{{ route('cathomesection') }}",
            method: "POST",
            data: {"_token": "{{ csrf_token() }}", "my_id": box.value, "status": status},
            success: function (data) {
                if (data && data.ok === false) {
                    alert(data.message);
                    setSwitch(box, false);
                    return;
                }
                $.Notification.notify('success', 'top right', 'Success ', status === 'online' ? 'Shown on the home page' : 'Removed from the home page');
            },
            error: function () {
                alert('Could not save. Please try again.');
                setSwitch(box, !box.checked);
            }
        });
    });

    // Puts a Switchery switch back without firing another change
    function setSwitch(box, on) {
        box.checked = on;
        var widget = box.nextElementSibling;
        if (widget && widget.classList.contains('switchery')) {
            widget.style.boxShadow = on ? 'rgb(199, 129, 19) 0px 0px 0px 11px inset' : 'rgb(223, 223, 223) 0px 0px 0px 0px inset';
            widget.style.borderColor = on ? 'rgb(199, 129, 19)' : 'rgb(223, 223, 223)';
            widget.style.backgroundColor = on ? 'rgb(199, 129, 19)' : 'rgb(255, 255, 255)';
            var knob = widget.querySelector('small');
            if (knob) { knob.style.left = on ? (widget.offsetWidth - knob.offsetWidth) + 'px' : '0px'; }
        }
    }
</script>

<script>


    $(document).on('change', '.featured', function() {

          var my_id = $(this).val(); 
          //alert(my_id);
        if(this.checked) 
        {
          var status="online";  
          //alert("Checked");
        }
        else
        {
            var status="offline";
            ///alert("UnChecked");
        } 


         $.ajax({

                url:"{{ route('catfeatured') }}",
                    method:"POST",
                    data: {"_token": "{{ csrf_token() }}","my_id": my_id,"status": status},
                    success:function (data) 
                    {
                        $.Notification.notify('success','top right', 'Success ', "Featured Updated Successfully !");
                    } 
                });
                    
        });

</script>

<script>


    $(document).on('change', '.active', function() {

          var my_id = $(this).val(); 
          //alert(my_id);
        if(this.checked) 
        {
          var status="online";  
          //alert("Checked");
        }
        else
        {
            var status="offline";
            ///alert("UnChecked");
        } 


         $.ajax({

                url:"{{ route('catactive') }}",
                    method:"POST",
                    data: {"_token": "{{ csrf_token() }}","my_id": my_id,"status": status},
                    success:function (data) 
                    {
                        $.Notification.notify('success','top right', 'Success ', "Updated Successfully !");
                    } 
                });
                    
        });

</script>

@endpush


@endsection