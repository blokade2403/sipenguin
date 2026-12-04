<!doctype html>
<html lang="en">
@include('layouts.head')

<body id="kt_body"
    class="header-fixed header-tablet-and-mobile-fixed toolbar-enabled toolbar-fixed aside-enabled aside-fixed"
    style="
      --kt-toolbar-height: 55px;
      --kt-toolbar-height-tablet-and-mobile: 55px;">
    <style>
        #kt_post { margin-top: -1.5rem !important; align-items: flex-start !important; }
        #kt_content_container { align-self: flex-start !important; margin-top: 0 !important; margin-bottom: 0 !important; }
        @media (max-width: 991.98px) {
            #kt_post { margin-top: -.75rem !important; }
        }
    </style>
    <div class="d-flex flex-column flex-root">
        <div class="page d-flex flex-row flex-column-fluid">
            @include('layouts.sidebar')
            <div class="wrapper d-flex flex-column flex-row-fluid" id="kt_wrapper">
                @include('layouts.header')
                <div class="content d-flex flex-column flex-column-fluid" id="kt_content">
                    @include('layouts.toolsbar')
                    <div class="post d-flex flex-column-fluid align-items-start" id="kt_post">
                        <!--begin::Container-->
                        {{-- @include('layouts.content') --}}
                        <div id="kt_content_container" class="container-fluid w-100">
                            @yield('content')
                        </div>
                        <!--end::Container-->
                    </div>
                    <!--end::Post-->
                </div>
                <!--end::Content-->
                @include('layouts.footer')
            </div>
            <!--end::Wrapper-->
        </div>
        <!--end::Page-->
    </div>
    <!--end::Root-->
    @include('layouts.modals')
    @include('layouts.scrolling')
    <!--end::Main-->
    @include('layouts.jquery')
    @include('layouts.js')
    @include('layouts.js_rkbu')
    @include('layouts.js_workflow')
    @stack('scripts')

</body>
<!--end::Body-->

</html>
