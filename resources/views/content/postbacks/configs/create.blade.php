@extends('layouts/contentNavbarLayout')

@section('title', 'Postback')
@section('page-title')
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb breadcrumb-style1 mb-0">
      <li class="breadcrumb-item active">
        <a href="javascript:void(0);">Postback</a>
      </li>
    </ol>
  </nav>
@endsection

@section('page-style')
  @vite('resources/assets/vendor/scss/pages/page-icons.scss')
@endsection

@section('content')

  <!-- Text alignment -->
  <div class="row mb-6">
    <div class="">
      <div class="card mb-4">
        <div class="card-body">
          <h5 class="card-header">Thêm Postback</h5>
          <div class="card-body pt-4">
            <form method="POST" action="{{ route('postbacks.configs.store') }}">
              @csrf
              <div class="row g-6">
                <div class="col-md-6">
                  <label for="name" class="form-label">Tên</label>
                  <input class="form-control" type="text" id="name" name="name" value=""
                    placeholder="Nhập tên postback  " />
                </div>
                <div class="col-md-6">
                  <label for="campagin_id" class="form-label">Chiến dịch</label>
                  <select id="campagin_id" class="select2 form-select" name="campagin_id"></select>
                </div>
                <div class="col-md-6">
                  <label for="method" class="form-label">HTTP Method</label>
                  <select id="method" class="select2 form-select" name="method">
                    <option value="GET">GET</option>
                    <option value="POST">POST</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label for="url" class="form-label">Postback URL</label>
                  <input class="form-control" type="text" name="url" id="url" value=""
                    placeholder="Nhập dường dẫn postback" />
                </div>
                <div class="col-md-6">
                  <label for="events" class="form-label">Events</label>
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="events" value="conversion.created" checked />
                    <label class="form-check-label">
                      Conversion Created
                    </label>
                  </div>
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="events" value="conversion.approved" checked />
                    <label class="form-check-label">
                      Conversion Approved
                    </label>
                  </div>
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="events" value="conversion.rejected" checked />
                    <label class="form-check-label">
                      Conversion Rejected
                    </label>
                  </div>
                </div>
              </div>
              <div class="mt-6">
                <button type="submit" class="btn btn-primary me-3">Lưu</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!--/ Text alignment -->
  <!-- Toast with Placements -->
  <x-toast type="info" message="Đăng ký rút tiền thành công!" />
  <!-- Toast with Placements -->

  <!--/ Card layout -->
@endsection
@section('page-script')
  <script></script>
@endsection
