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
    <div class="col">
      <div class="card">
        <div class="card-body">
          <div class="row">
            <div class="col-sm-6 col-md-4 mt-2 mt-md-0">
              <label class="form-label">Postback search</label>
              <input type="text" class="form-control" id="autoComplete" name="keyword" value="{{ request('keyword') }}"
                placeholder="Search postbacks..." />
            </div>
            <div class="col-sm-6 col-md-3 mt-4 mt-sm-auto">
              <a href="{{ route('postbacks.configs.create') }}" class="btn btn-primary" style="width: 100%;">
                <span class="tf-icons bx bx-plus bx-18px me-2"></span>Thêm postback
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="row mb-6">
    <div class="">
      <div class="card mb-4">
        <div class="card-body">
          <div>
            @if (!$configs->isEmpty())
              <div class="table-responsive text-nowrap">
                <table class="table">
                  <thead>
                    <tr>
                      <th>Tên</th>
                      <th>Chiến dịch</th>
                      <th>Phương thức</th>
                      <th>Trạng thái</th>
                      <th>Thao tác</th>
                    </tr>
                  </thead>
                  <tbody class="table-border-bottom-0">
                    @foreach ($configs as $key => $item)
                      <tr>
                        <td>
                          {{ $item->name }}
                        </td>
                        <td>
                          {{ $item->campagin_id ?? 'All' }}
                        </td>
                        <td>
                          <span class="badge bg-label-info me-1">{{ $item->method }}</span>
                        </td>
                        <td>
                          <span class="badge bg-label-success me-1">Active</span>
                        </td>
                        <td>
                          <div class="d-flex grap">
                            <div class="cursor-pointer mx-1"><i class="bx bxs-pencil" style="color: #696cf;f"></i></div>
                            <form id="detele-postback" action="{{ route('postbacks.configs.destroy', $item->id) }}"
                              method="POST">
                              @csrf
                              @method('DELETE')
                              <div class="cursor-pointer mx-1 btn-delete-postback"><i class="bx bxs-trash"
                                  style="color: #696cff;"></i></div>
                            </form>
                          </div>
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
              {{-- <div class="card-body">
                <x-paginate :paginator="$data" />
              </div> --}}
            @else
              <x-empty-data />
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>
  <!--/ Text alignment -->
  <!-- Toast with Placements -->
  @if (\Session::has('message'))
    <x-toast type="info" message="{{ \Session::get('message') }}" />
  @endif
  @if ($errors->any())
    <x-toast type="error" message="{{ $errors->first() }}" />
  @endif
  <!-- Toast with Placements -->

  <!--/ Card layout -->
@endsection
@section('page-script')

  <script>
    $(document).ready(function() {
      @if (Session::has('message') || $errors->any())
        {
          toastShow();
        }
      @endif
    });

    $(".btn-delete-postback").click(function() {
      $(this).parent().submit();
    });
  </script>
@endsection
