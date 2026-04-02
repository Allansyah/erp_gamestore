@extends('layouts.main')

@push('css')
    <!--begin::Vendor Stylesheets(used by this page)-->

    <!--end::Vendor Stylesheets-->
@endpush


@section('content')


    {{--    {{ Auth::user()->roles->pluck('name') }}--}}



@endsection

@push('js')
    <!--begin::Vendors Javascript(used by this page)-->

    <!--end::Vendors Javascript-->
    <!--begin::Custom Javascript(used by this page)-->

    <!--end::Custom Javascript-->
    <!--end::Javascript-->
@endpush
