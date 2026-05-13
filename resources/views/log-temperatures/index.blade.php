@extends('layouts.app')

@section('title', 'Log Temperature')
@section('page_title', 'Log Temperature')
@section('page_subtitle', 'Raw data hasil subscribe MQTT esp32/sensor/*')

@section('content')
    <div class="card">
        <div class="card-body">
            <table id="tbl" class="table table-hover align-middle" style="width:100%">
                <thead>
                    <tr>
                        <th>Temperature (°C)</th>
                        <th>Humidity (%)</th>
                        <th>Pressure (hPa)</th>
                        <th>Created At</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
$(function () {
    $('#tbl').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('log-temperatures.data') }}",
        order: [[0, 'desc']],
        pageLength: 25,
        columns: [
            { data: 't', name: 't' },
            { data: 'h', name: 'h' },
            { data: 'p', name: 'p' },
            { data: 'created_at', name: 'created_at' },
        ]
    });
});
</script>
@endpush
