{{-- ---------- Banner Permintaan Saldo Masuk & Keluar ---------- --}}
@if (isset($incomingFundRequests) && $incomingFundRequests->isNotEmpty())
    <div class="card card-pad mb-4 border-l-4" style="border-left: 4px solid #f97316; background: rgba(249, 115, 22, 0.04);">
        <div class="flex items-center justify-between mb-3">
            <h3 class="font-bold flex items-center gap-2 text-warning" style="margin: 0; font-size: 15px;">
                <i class="fa-solid fa-bell" aria-hidden="true"></i> Permintaan Saldo Masuk ({{ $incomingFundRequests->count() }})
            </h3>
            <span class="badge badge-warning">Menunggu Tindakan Anda</span>
        </div>
        <p class="text-xs text-muted mb-3">Anggota berikut meminta Anda menyetorkan saldo/iuran ke kas bersama ini. Saldo aset pribadi Anda hanya akan terpotong setelah Anda menyetujuinya.</p>

        <div class="flex flex-col gap-2">
            @foreach ($incomingFundRequests as $req)
                <div class="card card-pad flex items-center justify-between gap-3 flex-wrap" style="background: var(--surface-bg, #fff);">
                    <div class="flex items-center gap-3">
                        <div class="avatar avatar-sm" style="background: rgba(249, 115, 22, 0.15); color: #f97316; font-weight: bold; border-radius: 999px; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center;">
                            <i class="fa-solid fa-hand-holding-dollar"></i>
                        </div>
                        <div>
                            <div class="font-semibold text-sm">
                                {{ $req->requester?->nama_lengkap ?: $req->requester?->username ?: 'Anggota' }}
                                <span class="text-xs text-muted font-normal">(@{{ $req->requester?->username }})</span>
                            </div>
                            <div class="text-xs text-muted mt-0.5">
                                Meminta: <strong class="text-expense">{{ \App\Support\Money::rupiah($req->amount) }}</strong>
                                @if ($req->description)
                                    &bull; <em>"{{ $req->description }}"</em>
                                @endif
                                &bull; <span title="{{ $req->created_at }}">{{ $req->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" class="btn btn-primary btn-sm" data-open-modal="accept-fund-req-{{ $req->id }}">
                            <i class="fa-solid fa-check" aria-hidden="true"></i> Terima & Setor
                        </button>

                        <form method="POST" action="{{ route('shared.fund-requests.reject', [$book, $req]) }}" onsubmit="return confirm('Apakah Anda yakin ingin menolak permintaan saldo ini?');">
                            @csrf
                            <button type="submit" class="btn btn-ghost btn-sm text-expense">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i> Tolak
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Modal Terima Permintaan Saldo --}}
                <div class="modal-backdrop" id="accept-fund-req-{{ $req->id }}" hidden>
                    <div class="modal" role="dialog" aria-modal="true">
                        <div class="modal-head">
                            <h2 class="font-semibold">Terima Permintaan Saldo</h2>
                            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </div>
                        <form method="POST" action="{{ route('shared.fund-requests.accept', [$book, $req]) }}">
                            @csrf
                            <div class="modal-body">
                                <p class="text-sm mb-3">
                                    Anda akan menyetorkan <strong>{{ \App\Support\Money::rupiah($req->amount) }}</strong> ke kas bersama <strong>{{ $book->name }}</strong> sesuai permintaan dari <strong>{{ $req->requester?->nama_lengkap ?: $req->requester?->username }}</strong>.
                                </p>
                                @if ($req->description)
                                    <div class="alert alert-neutral mb-3 text-xs">
                                        <strong>Keperluan:</strong> {{ $req->description }}
                                    </div>
                                @endif

                                <div class="field mb-3">
                                    <label class="label" for="accept_asset_{{ $req->id }}">Pilih Aset Pribadi untuk Pembayaran <span class="text-expense">*</span></label>
                                    <select id="accept_asset_{{ $req->id }}" name="asset_id" class="select" required>
                                        @if (isset($personalAssets) && $personalAssets->isNotEmpty())
                                            @foreach ($personalAssets as $pa)
                                                <option value="personal:{{ $pa->id }}" {{ $pa->balance < $req->amount ? 'disabled' : '' }}>
                                                    {{ $pa->name }} (Saldo: {{ \App\Support\Money::rupiah($pa->balance) }})
                                                    @if ($pa->balance < $req->amount) - [Saldo tidak mencukupi] @endif
                                                </option>
                                            @endforeach
                                        @else
                                            <option value="" disabled selected>Tidak ada aset pribadi</option>
                                        @endif
                                    </select>
                                    <p class="text-xs text-muted mt-1">Saldo aset pribadi Anda akan berkurang dan otomatis tercatat di riwayat pengeluaran pribadi Anda.</p>
                                </div>
                            </div>
                            <div class="modal-foot">
                                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa-solid fa-check" aria-hidden="true"></i> Konfirmasi & Setor Saldo
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

@if (isset($outgoingFundRequests) && $outgoingFundRequests->isNotEmpty())
    <div class="card card-pad mb-4 border-l-4" style="border-left: 4px solid #3b82f6; background: rgba(59, 130, 246, 0.04);">
        <div class="flex items-center justify-between mb-2">
            <h4 class="font-semibold text-sm flex items-center gap-2 text-brand" style="margin: 0;">
                <i class="fa-solid fa-clock-rotate-left"></i> Permintaan Saldo Terkirim ({{ $outgoingFundRequests->count() }})
            </h4>
        </div>
        <div class="flex flex-col gap-2">
            @foreach ($outgoingFundRequests as $outReq)
                <div class="flex items-center justify-between gap-3 text-xs py-1 flex-wrap">
                    <div>
                        Menunggu persetujuan dari <strong>{{ $outReq->targetUser?->nama_lengkap ?: $outReq->targetUser?->username }}</strong> sebesar <strong>{{ \App\Support\Money::rupiah($outReq->amount) }}</strong>
                        @if ($outReq->description)
                            &bull; <em>"{{ $outReq->description }}"</em>
                        @endif
                        &bull; <span class="text-muted">{{ $outReq->created_at->diffForHumans() }}</span>
                    </div>
                    <form method="POST" action="{{ route('shared.fund-requests.cancel', [$book, $outReq]) }}" onsubmit="return confirm('Batalkan permintaan saldo ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-ghost btn-xs text-muted hover:text-expense">
                            <i class="fa-solid fa-trash-can"></i> Batalkan
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
@endif
