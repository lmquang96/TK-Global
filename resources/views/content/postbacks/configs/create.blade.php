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
          <h5 class="card-header">Thông tin thanh toán</h5>
          <div class="card-body pt-4">
            <form method="POST" action="{{ route('profile-update-payment-info') }}">
              @csrf
              @method('PUT')
              <div class="row g-6">
                <div class="col-md-6">
                  <label for="bank_owner" class="form-label">Chủ tài khoản</label>
                  <input class="form-control" type="text" id="bank_owner" name="bank_owner"
                    value="{{ auth()->user()->profile->bank_owner ?? '' }}"
                    placeholder="Nhập tên chủ tài khoản ngân hàng của bạn" />
                </div>
                <div class="col-md-6">
                  <label for="bank_number" class="form-label">Số tài khoản</label>
                  <input class="form-control" type="text" name="bank_number" id="bank_number"
                    value="{{ auth()->user()->profile->bank_number ?? '' }}"
                    placeholder="Nhập số tài khoản ngân hàng  của bạn" />
                </div>
                <div class="col-md-6">
                  <label for="bank" class="form-label">Ngân hàng</label>
                  <select id="bank" class="select2 form-select" name="bank"></select>
                </div>
                <div class="col-md-6">
                  <label for="bank_branch" class="form-label">Chi nhánh</label>
                  <input class="form-control" type="text" name="bank_branch" id="bank_branch"
                    value="{{ auth()->user()->profile->bank_branch ?? '' }}"
                    placeholder="Nhập tên chi nhánh ngân hàng của bạn" />
                </div>
                <div class="col-md-6">
                  <label for="citizen_id_no" class="form-label">Số CMT/CCCD</label>
                  <input class="form-control" type="text" name="citizen_id_no" id="citizen_id_no"
                    value="{{ auth()->user()->profile->citizen_id_no ?? '' }}" placeholder="Nhập số CMT/CCCD của bạn" />
                </div>
                <div class="col-md-6">
                  <label for="citizen_id_date" class="form-label">Ngày cấp</label>
                  <x-date-input name="citizen_id_date"
                    value="{{ auth()->user()->profile->citizen_id_date ?? \Carbon\Carbon::now()->format('Y-m-d') }}" />
                </div>
                <div class="col-md-6">
                  <label for="citizen_id_place" class="form-label">Nơi cấp</label>
                  <input class="form-control" type="text" name="citizen_id_place" id="citizen_id_place"
                    value="{{ auth()->user()->profile->citizen_id_place ?? '' }}"
                    placeholder="Nhập nơi cấp CMT/CCCD của bạn" />
                </div>
                <div class="col-md-6">
                  <label for="tax" class="form-label">Mã số thuế</label>
                  <input class="form-control" type="text" name="tax" id="tax"
                    value="{{ auth()->user()->profile->tax ?? '' }}" placeholder="Nhập mã số thuế của bạn" />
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
