@php use app\HRD\Support\CsrfGuard; @endphp
@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-admin-page">
@php $csrf = (new CsrfGuard())->token(); @endphp
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4"><div><span class="text-uppercase text-info small font-weight-bold">Workflow HRD</span><h2 class="mb-1">Notifikasi</h2><p class="text-muted mb-0">Riwayat pemberitahuan aktivitas HRD untuk akun ini.</p></div><a href="HRD-Approval" class="btn btn-outline-info mt-3 mt-md-0"><i class="fas fa-inbox mr-1"></i>Inbox Approval</a></div>
<div id="notificationMessage" class="alert d-none"></div><div class="card shadow-sm border-0"><div class="list-group list-group-flush">@forelse (($notifications ?? []) as $notification)<div class="list-group-item d-flex justify-content-between align-items-start {{ empty($notification->read_at) ? 'bg-light' : '' }}"><div class="mr-3"><strong>{{ $notification->title }}</strong><div class="small text-muted mt-1">{{ $notification->message }}</div><div class="small text-muted mt-2">{{ $notification->created_at }}</div></div>@if (empty($notification->read_at))<button class="btn btn-sm btn-outline-info mark-notification" data-id="{{ (int) $notification->id }}">Tandai dibaca</button>@else<span class="badge badge-light border">Sudah dibaca</span>@endif</div>@empty<div class="p-5 text-center text-muted"><i class="fas fa-bell-slash fa-2x mb-3 d-block"></i>Belum ada notifikasi.</div>@endforelse</div></div>
</div>
@endsection

@section('js')
<script>(function(){const csrf=@json($csrf),message=document.getElementById('notificationMessage');document.addEventListener('click',async event=>{const button=event.target.closest('.mark-notification');if(!button||button.disabled)return;const data=new FormData();data.append('_hrd_csrf',csrf);data.append('notification_id',button.dataset.id);button.disabled=true;try{const response=await fetch('HRD-Notifikasi-Read',{method:'POST',body:data,headers:{Accept:'application/json'}}),payload=await response.json();if(!response.ok||!payload.status)throw new Error(payload.message||'Notifikasi belum dapat diperbarui.');const item=button.closest('.list-group-item');item.classList.remove('bg-light');const read=document.createElement('span');read.className='badge badge-light border';read.textContent='Sudah dibaca';button.replaceWith(read);KjHrisUi.setMessage(message,'success','Notifikasi ditandai sudah dibaca.');}catch(error){button.disabled=false;KjHrisUi.setMessage(message,'danger',error.message);}});})();</script>
@endsection
