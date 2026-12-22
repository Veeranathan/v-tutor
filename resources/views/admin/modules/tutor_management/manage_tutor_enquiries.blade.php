@extends('admin.layouts.app')

@section('title')
Tutor Enquiries
@endsection

@section('links')
@include('admin.includes.links')
<script src="{{ public_asset('admin/assets/js/modernizr.min.js') }}"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.10.20/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
    .te {
        color: #0d1b3e;
        font-size: 14px;
    }

    .te h1 {
        font-size: 28px;
        font-weight: 700;
        margin: 0 0 4px;
    }

    .te .te-sub {
        color: #52607c;
        margin: 0 0 16px;
        font-size: 15px;
    }

    .te-stats {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 18px;
        margin-bottom: 16px;
        max-width: 1172px;
    }

    .te-stat {
        display: flex;
        align-items: center;
        gap: 22px;
        min-height: 95px;
        padding: 8px 19px;
        border-radius: 12px;
        border: 1px solid;
    }

    .te-stat b {
        display: block;
        font-size: 34px;
        line-height: 1;
    }

    .te-stat div span {
        display: block;
        font-size: 17px;
        font-weight: 500;
    }

    .te-stat small {
        display: block;
        font-size: 14px;
    }

    .te-ico {
        width: 70px;
        height: 64px;
        flex: none;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 38px;
    }

    .te-stat.blue {
        background: #eaf2fe;
        border-color: #d5e3fb;
    }

    .blue .te-ico {
        background: #cfe0fc;
        color: #0a5ee8;
    }

    .te-stat.green {
        background: #edf9f2;
        border-color: #d6f0e0;
    }

    .green .te-ico {
        background: #d2f1dd;
        color: #0f9d45;
    }

    .te-stat.red {
        background: #fdeef0;
        border-color: #f8d6da;
    }

    .red .te-ico {
        background: #fbd5d9;
        color: #dc1f2e;
    }

    .te-grid {
        display: grid;
        grid-template-columns: minmax(0, 707px) minmax(340px, 1fr);
        gap: 16px;
        margin-bottom: 20px;
    }

    .te-card {
        background: #fff;
        border: 1px solid #e3e9f3;
        border-radius: 12px;
        min-width: 0;
    }

    .te-filters {
        padding: 10px 16px 14px;
    }

    .te-search {
        position: relative;
        margin-bottom: 14px;
    }

    .te-search i {
        position: absolute;
        left: 15px;
        top: 9px;
        font-size: 18px;
    }

    .te .te-search input {
        height: 41px;
        padding-left: 46px;
        border-radius: 8px;
        border: 1px solid #cbd5e6;
    }

    .te-selects {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
    }

    .te .te-selects select {
        width: 190px;
        height: 38px;
        border-radius: 8px;
        border: 1px solid #cbd5e6;
        font-weight: 500;
    }

    #tutor-enquiries {
        width: 100% !important;
        margin: 0 !important;
        border-collapse: collapse !important;
    }

    #tutor-enquiries thead th {
        font-size: 12px;
        font-weight: 700;
        background: #f6f8fc;
        white-space: nowrap;
        padding: 13px 7px;
        text-align: center;
        border: 0;
        border-top: 1px solid #e3e9f3;
        border-bottom: 1px solid #e3e9f3;
    }

    #tutor-enquiries tbody td {
        padding: 7px;
        height: 56px;
        vertical-align: middle;
        text-align: center;
        border: 0;
        border-bottom: 1px solid #e3e9f3;
        font-size: 13.5px;
        font-weight: 500;
        background: transparent;
        box-shadow: none;
    }

    #tutor-enquiries tbody tr {
        cursor: pointer;
        background: #fff;
    }

    #tutor-enquiries tbody tr.is-selected {
        background: #dbeafe;
    }

    .te-link {
        color: #0a5ee8;
        font-weight: 700;
        white-space: nowrap;
    }

    .te-when {
        white-space: nowrap;
    }

    .te-foot {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        padding: 10px 16px;
    }

    .te-foot .dataTables_info {
        float: none;
        padding: 0;
    }

    .te-foot .dataTables_paginate {
        float: none;
        padding: 0;
    }

    .te-foot .dataTables_paginate .paginate_button {
        display: inline-block;
        min-width: 38px;
        padding: 7px 10px !important;
        margin-left: 6px !important;
        text-align: center;
        border: 1px solid #cbd5e6 !important;
        border-radius: 7px;
        background: #fff !important;
        color: #0d1b3e !important;
        font-weight: 600;
        cursor: pointer;
    }

    .te-foot .dataTables_paginate .paginate_button.current {
        background: #0a5ee8 !important;
        border-color: #0a5ee8 !important;
        color: #fff !important;
    }

    .te-badge {
        display: inline-block;
        min-width: 76px;
        padding: 4px 10px;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 700;
        text-align: center;
        background: #eef1f6;
        color: #4a5875;
    }

    .te-badge.open {
        background: #dcf5e4;
        color: #087a32;
    }

    .te-badge.blocked {
        background: #ffefcc;
        color: #a85800;
    }

    .te-badge.delivery_failed {
        background: #fde0e3;
        color: #c5101f;
    }

    .te-badge.pending_verification {
        background: #e2ecfd;
        color: #1a4fb0;
    }

    .te-detail {
        padding: 0 18px 14px;
        align-self: start;
    }

    .te-dhead {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px 0;
        border-bottom: 1px solid #e3e9f3;
    }

    .te-dhead h3 {
        font-size: 20px;
        font-weight: 700;
        margin: 0;
    }

    .te-dhead .te-title {
        margin-right: auto;
    }

    .te-mail {
        width: 57px;
        height: 49px;
        border-radius: 9px;
        background: #d6e6fd;
        color: #0a5ee8;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
    }

    .te-people {
        display: flex;
        flex-wrap: wrap;
        gap: 10px 26px;
        padding: 12px 0;
    }

    .te-people>div {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .te-people i {
        font-size: 27px;
        color: #0a5ee8;
    }

    .te-people small {
        display: block;
        font-weight: 700;
        font-size: 12.5px;
    }

    .te-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 18px;
        border-bottom: 1px solid #e3e9f3;
        margin-bottom: 13px;
    }

    .te-tabs button {
        background: none;
        border: 0;
        border-bottom: 3px solid transparent;
        padding: 10px 8px;
        font-weight: 600;
    }

    .te-tabs button.active {
        color: #0a5ee8;
        border-bottom-color: #0a5ee8;
    }

    .te-pane {
        display: none;
    }

    .te-pane.active {
        display: block;
    }

    #pane_chat {
        max-height: 420px;
        overflow-y: auto;
    }

    .te-msg {
        display: flex;
        gap: 14px;
        margin-bottom: 13px;
    }

    .te-av {
        width: 45px;
        height: 45px;
        flex: none;
        border-radius: 50%;
        background: #dbe8fd;
        color: #0b3f99;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .te-bubble {
        flex: 1;
        min-width: 0;
        background: #f4f6fb;
        border: 1px solid #e3e9f3;
        border-radius: 12px;
        padding: 9px 15px;
    }

    .te-msg.tutor .te-bubble {
        background: #e4effe;
        border-color: #d5e5fc;
    }

    .te-msg-top {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 6px;
    }

    .te-msg-top span {
        font-size: 13px;
    }

    .te-bubble p {
        margin: 4px 0 0;
        white-space: pre-line;
        overflow-wrap: anywhere;
    }

    .te-row {
        display: flex;
        justify-content: space-between;
        gap: 16px;
        padding: 10px 0;
        border-bottom: 1px solid #f0f0f0;
    }

    .te-note {
        display: flex;
        gap: 14px;
        align-items: center;
        margin-top: 11px;
        padding: 11px 16px;
        background: #eaf2fe;
        border-radius: 10px;
    }

    .te-note i {
        font-size: 27px;
        color: #0a5ee8;
    }

    .te-note strong {
        display: block;
        color: #0b3fc4;
    }

    @media (max-width: 1279px) {
        .te-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 767px) {
        .te-stats {
            grid-template-columns: 1fr;
        }
    }
</style>
@endsection

@section('header')
@include('admin.includes.header')
@endsection

@section('sidebar')
@include('admin.includes.sidebar')
@endsection

@section('content')
<div class="content">
    <div class="container-fluid te">

        <h1>Tutor Enquiries</h1>
        <p class="te-sub">Monitor parent-tutor conversations and email delivery through the automated tutor messaging service.</p>

        @include('admin.includes.message')

        <div class="te-stats">
            <div class="te-stat blue">
                <span class="te-ico"><i class="bi bi-envelope"></i></span>
                <div><b>{{ $stats['total'] }}</b><span>Total Enquiries</span></div>
            </div>
            <div class="te-stat green">
                <span class="te-ico"><i class="bi bi-chat-dots"></i></span>
                <div><b>{{ $stats['open'] }}</b><span>Open Enquiries</span></div>
            </div>
            <div class="te-stat red">
                <span class="te-ico"><i class="bi bi-exclamation-triangle"></i></span>
                <div><b>{{ $stats['attention'] }}</b><span>Needs Attention</span><small>(Delivery Failed)</small></div>
            </div>
        </div>

        <div class="te-grid">

            <div class="te-card">
                <div class="te-filters">
                    <div class="te-search">
                        <i class="bi bi-search"></i>
                        <form autocomplete="off">
                            <input type="text" style="display:none" autocomplete="username">
                            <input
                                type="text"
                                id="f_q"
                                name="random_search_field_9281"
                                class="form-control"
                                autocomplete="off"
                                placeholder="Search by enquiry ID, parent, tutor or subject...">
                        </form>
                        <!-- <input type="text" id="f_q" class="form-control" autocomplete="off" placeholder="Search by enquiry ID, parent, tutor or subject..."> -->
                    </div>
                    <div class="te-selects">
                        <select id="f_status" class="form-control">
                            <option value="">All Statuses</option>
                            <option value="pending_verification">Pending Verification</option>
                            <option value="open">Open</option>
                            <option value="closed">Closed</option>
                            <option value="delivery_failed">Delivery Failed</option>
                        </select>
                        <select class="form-control" id="tutor_id" name="tutor_id">
                            <option value="">All Tutors</option>

                            @foreach($tutors as $tutor)
                            <option value="{{ $tutor->id }}">
                                {{ $tutor->f_name }} {{ $tutor->l_name }}
                            </option>
                            @endforeach
                        </select>
                        <select id="f_days" class="form-control">
                            <option value="" selected>All Days</option>
                            <option value="7">Last 7 Days</option>
                            <option value="30">Last 30 Days</option>
                            <option value="90">Last 90 Days</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="tutor-enquiries">
                        <thead>
                            <tr>
                                <!-- <th><input type="checkbox" id="te_all" aria-label="Select all"></th> -->
                                <th>Enquiry ID</th>
                                <th>Parent / Enquirer</th>
                                <th>Tutor</th>
                                <th>Subject / Topic</th>
                                <th>Status</th>
                                <th>Last Activity</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <div class="te-card te-detail" id="te_detail" style="display:none;">
                <div class="te-dhead">
                    <span class="te-mail"><i class="bi bi-envelope"></i></span>
                    <div class="te-title">
                        <h3>Enquiry Details</h3><span id="te_ref"></span>
                    </div>
                    <span class="te-badge" id="te_status"></span>
                </div>

                <div class="te-people">
                    <div><i class="bi bi-person-plus"></i><span><small>Parent / Enquirer</small><span id="te_parent"></span></span></div>
                    <div><i class="bi bi-mortarboard"></i><span><small>Tutor</small><span id="te_tutor"></span></span></div>
                    <div><i class="bi bi-book"></i><span><small>Subject / Topic</small><span id="te_subject"></span></span></div>
                </div>

                <div class="te-tabs">
                    <button type="button" class="active" data-pane="#pane_chat">Conversation</button>
                    <button type="button" data-pane="#pane_log">Activity Log</button>
                </div>

                <div class="te-pane active" id="pane_chat"></div>
                <div class="te-pane" id="pane_info"></div>
                <div class="te-pane" id="pane_log"></div>

                <div class="te-note">
                    <i class="bi bi-info-circle"></i>
                    <div>
                        <strong>This conversation is managed automatically by V-Tutor’s messaging service.</strong>
                        Messages are delivered via email. Personal contact details are kept private.
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>
@endsection

@section('footer')
@include('admin.includes.footer')
@endsection

@section('script')
@include('admin.includes.script')

<script src="https://cdn.datatables.net/1.10.25/js/jquery.dataTables.min.js"></script>

<script>
    $(document).ready(function() {

        var request = null;

        var statuses = {
            pending_verification: 'Pending Verification',
            open: 'Open',
            closed: 'Closed',
            blocked: 'Blocked',
            delivery_failed: 'Delivery Failed'
        };
        var showUrl = "{{ route('tutor.enquiries.show', ':id') }}";

        function esc(v) {
            if (v === null || v === undefined) {
                return '';
            }

            return $('<div>').text(v).html();
        }

        function badge(status) {
            return '<span class="te-badge ' + esc(status) + '">' + esc(statuses[status] || status) + '</span>';
        }

        function filters() {
            return {
                q: $('#f_q').val(),
                status: $('#f_status').val(),
                days: $('#f_days').val(),
                tutor_id: $('#tutor_id').val()

            };
        }

        var dataTableObj = {
            processing: true,
            serverSide: true,
            serverMethod: 'get',
            searching: false,
            ordering: false,
            paging: true,
            pageLength: 10,
            lengthChange: false,
            dom: 'rt<"te-foot"ip>',
            pagingType: 'simple_numbers',
            autoWidth: false,

            language: {
                emptyTable: 'No enquiries found',
                zeroRecords: 'No enquiries found',
                info: 'Showing _START_ – _END_ of _TOTAL_ enquiries',
                infoEmpty: 'Showing 0 enquiries',
                paginate: {
                    previous: '&lsaquo;',
                    next: '&rsaquo;'
                }
            },

            ajax: {
                url: "{{ route('manage.tutors.enquiries') }}",
                type: 'GET',

                data: function(d) {
                    d._token = "{{ csrf_token() }}";
                    $.extend(d, filters());
                },

                error: function(xhr) {
                    toastr.error('Could not load enquiries (' + xhr.status + ')');
                },

                dataSrc: function(resp) {
                    return resp.data || [];
                }
            },

            columns: [
                {
                    data: 'reference_id',
                    render: function(d) {
                        return '<a href="javascript:void(0);" class="te-link">' + esc(d) + '</a>';
                    }
                },
                {
                    data: 'parent',
                    render: esc
                },
                {
                    data: 'tutor',
                    render: esc
                },
                {
                    data: 'subject',
                    render: esc
                },
                {
                    data: 'status',
                    render: badge
                },
                {
                    data: 'last_activity',
                    render: function(d) {
                        return '<span class="te-when">' + esc(d).replace(/(\d{4}), /, '$1<br>') + '</span>';
                    }
                }
            ],

            drawCallback: function() {
                $('#te_all').prop('checked', false);

                var first = $('#tutor-enquiries tbody tr:first');
                var row = this.api().row(first).data();

                if (row) {
                    loadDetail(row.id, first);
                } else {
                    if (request) {
                        request.abort();
                    }
                    $('#te_detail').hide();
                }
            }
        };

        var table = dataTableCall(dataTableObj, "tutor-enquiries");

        var searchTimer = null;

        $('#f_q').on('input', function() {
            clearTimeout(searchTimer);

            searchTimer = setTimeout(function() {
                table.ajax.reload();
            }, 400);
        });

        $('#f_status, #f_days, #tutor_id').on('change', function() {
            table.ajax.reload();
        });
        $('#te_all').on('change', function() {
            $('.te-check').prop('checked', this.checked);
        });

        function showPane(id) {
            $('.te-tabs button').removeClass('active')
                .filter('[data-pane="' + id + '"]').addClass('active');
            $('.te-pane').removeClass('active');
            $(id).addClass('active');
        }

        function infoRow(label, value) {
            return '<div class="te-row"><span>' + esc(label) + '</span><span>' + esc(value) + '</span></div>';
        }

        function fillDetail(e) {
            $('#te_ref').text(e.reference_id);
            $('#te_status').attr('class', 'te-badge ' + e.status).text(statuses[e.status] || e.status);
            $('#te_parent').text(e.parent_name);
            $('#te_tutor').text(e.tutor);
            $('#te_subject').text(e.subject);

            var chat = $.map(e.messages, function(m) {
                var isTutor = m.sender_type === 'tutor';

                var name = isTutor ? e.tutor : e.parent_name;
                var initials = $.map(String(name).split(' ').slice(0, 2), function(p) {
                    return p.charAt(0).toUpperCase();
                }).join('');

                return '<div class="te-msg ' + (isTutor ? 'tutor' : '') + '">' +
                    '<span class="te-av">' + esc(initials) + '</span><div class="te-bubble">' +
                    '<div class="te-msg-top">' +
                    '<strong>' + esc(isTutor ? e.tutor : e.parent_name) + ' (' + (isTutor ? 'Tutor' : 'Parent') + ')</strong>' +
                    '<span>' + esc(m.time) + '</span></div>' +
                    '<p>' + esc(m.body) + '</p></div></div>';
            }).join('');

            $('#pane_chat').html(chat || '<p>No messages yet.</p>');

            $('#pane_info').html(
                infoRow('Enquirer type', e.is_guest ? 'Guest' : 'Registered parent') +
                infoRow('Email verified', e.verified ? 'Yes' : 'No') +
                infoRow('Created', e.created) +
                infoRow('Messages', e.messages.length)
            );

            $('#pane_log').html(
                infoRow('Enquiry created', e.created) +
                $.map(e.messages, function(m) {
                    return infoRow(m.sender_type + ' message: ' + m.delivery_status, m.time);
                }).join('')
            );
        }

        function loadDetail(id, tr) {
            $('#tutor-enquiries tbody tr').removeClass('is-selected');
            tr.addClass('is-selected');
            $('#te_detail').hide();

            if (request) {
                request.abort();
            }

            request = $.get(showUrl.replace(':id', id))
                .done(function(resp) {
                    fillDetail(resp);
                    showPane('#pane_chat');
                    $('#te_detail').show();
                })
                .fail(function(xhr, status) {
                    if (status !== 'abort') {
                        toastr.error('Unable to load the enquiry.');
                    }
                });
        }

        $('#tutor-enquiries tbody').on('click', 'tr', function(e) {
            if ($(e.target).is('input')) {
                return;
            }

            var row = table.row(this).data();

            if (row) {
                loadDetail(row.id, $(this));
            }
        });

        $('.te-tabs button').on('click', function() {
            showPane($(this).data('pane'));
        });
    });
</script>
@endsection