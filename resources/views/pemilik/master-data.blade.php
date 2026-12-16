@extends('layouts.app')

@section('title', 'Master Data Toko')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#0B1405]">Master Data Toko</h1>
                <p class="text-sm text-[#4A7C0E]">
                    Kelola daftar produk, kategori, dan pemasok yang menjadi acuan pencatatan gudang.
                </p>
            </div>

            <form method="GET" action="{{ route('pemilik.master-data') }}" class="flex items-center gap-2">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input
                    type="search"
                    name="q"
                    value="{{ $q }}"
                    placeholder="Cari nama produk, kategori, pemasok..."
                    class="min-h-[42px] w-64 rounded-xl border border-[#4A7C0E]/35 bg-white px-3.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60"
                >
                <button
                    type="submit"
                    data-motion-press
                    class="min-h-[42px] rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                >
                    Cari
                </button>
            </form>
        </div>

        {{-- Tab Navigasi Master Data (garis bawah 2px, tanpa pill box) --}}
        <nav class="flex flex-wrap gap-6 border-b border-[#4A7C0E]/25" aria-label="Tab master data">
            @php
                $tabs = [
                    ['key' => 'produk', 'label' => 'Produk', 'count' => $counts['produk']],
                    ['key' => 'kategori', 'label' => 'Kategori', 'count' => $counts['kategori']],
                    ['key' => 'pemasok', 'label' => 'Pemasok', 'count' => $counts['supplier']],
                ];
            @endphp
            @foreach ($tabs as $item)
                @php $isCurrent = $tab === $item['key']; @endphp
                <a
                    href="{{ route('pemilik.master-data', ['tab' => $item['key'], 'q' => $q !== '' ? $q : null]) }}"
                    class="pb-3 text-sm okcek-tabular border-b-2 transition-colors {{ $isCurrent ? 'border-[#0B1405] font-bold text-[#0B1405]' : 'border-transparent font-medium text-[#1F3D0D] hover:text-[#0B1405]' }}"
                >
                    {{ $item['label'] }} ({{ $item['count'] }})
                </a>
            @endforeach
        </nav>

        @if ($tab === 'produk')
            {{-- Form Tambah Produk --}}
            <section class="okcek-card rounded-2xl p-6 space-y-4">
                <h2 class="text-base font-bold text-[#0B1405]">Tambah Produk Baru</h2>
                <form method="POST" action="{{ route('pemilik.produk.store') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @csrf
                    <div>
                        <label for="produk-nama" class="block text-xs font-semibold text-[#1F3D0D] mb-1">Nama Produk</label>
                        <input id="produk-nama" name="nama" type="text" value="{{ old('nama') }}" required class="w-full min-h-[40px] rounded-xl border border-[#4A7C0E]/35 bg-white px-3 text-sm text-[#0B1405]">
                        @error('nama') <p class="mt-1 text-xs font-semibold text-[#0B1405]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="produk-satuan" class="block text-xs font-semibold text-[#1F3D0D] mb-1">Satuan</label>
                        <input id="produk-satuan" name="satuan" type="text" value="{{ old('satuan') }}" placeholder="lembar, rim, pak" required class="w-full min-h-[40px] rounded-xl border border-[#4A7C0E]/35 bg-white px-3 text-sm text-[#0B1405]">
                        @error('satuan') <p class="mt-1 text-xs font-semibold text-[#0B1405]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="produk-kategori" class="block text-xs font-semibold text-[#1F3D0D] mb-1">Kategori</label>
                        <select id="produk-kategori" name="kategori_id" required class="w-full min-h-[40px] rounded-xl border border-[#4A7C0E]/35 bg-white px-3 text-sm text-[#0B1405]">
                            <option value="">Pilih kategori</option>
                            @foreach ($allKategori as $kat)
                                <option value="{{ $kat->id }}" @selected(old('kategori_id') == $kat->id)>{{ $kat->nama }}</option>
                            @endforeach
                        </select>
                        @error('kategori_id') <p class="mt-1 text-xs font-semibold text-[#0B1405]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="produk-supplier" class="block text-xs font-semibold text-[#1F3D0D] mb-1">Pemasok</label>
                        <select id="produk-supplier" name="supplier_id" required class="w-full min-h-[40px] rounded-xl border border-[#4A7C0E]/35 bg-white px-3 text-sm text-[#0B1405]">
                            <option value="">Pilih pemasok</option>
                            @foreach ($allSupplier as $sup)
                                <option value="{{ $sup->id }}" @selected(old('supplier_id') == $sup->id)>{{ $sup->nama }}</option>
                            @endforeach
                        </select>
                        @error('supplier_id') <p class="mt-1 text-xs font-semibold text-[#0B1405]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="produk-stok-min" class="block text-xs font-semibold text-[#1F3D0D] mb-1">Stok Minimum</label>
                        <input id="produk-stok-min" name="stok_minimum" type="number" min="0" value="{{ old('stok_minimum', 5) }}" required class="w-full min-h-[40px] rounded-xl border border-[#4A7C0E]/35 bg-white px-3 text-sm text-[#0B1405] okcek-tabular">
                        @error('stok_minimum') <p class="mt-1 text-xs font-semibold text-[#0B1405]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="produk-stok-awal" class="block text-xs font-semibold text-[#1F3D0D] mb-1">Stok Awal (Opsional)</label>
                        <input id="produk-stok-awal" name="stok_awal" type="number" min="0" value="{{ old('stok_awal', 0) }}" class="w-full min-h-[40px] rounded-xl border border-[#4A7C0E]/35 bg-white px-3 text-sm text-[#0B1405] okcek-tabular">
                        @error('stok_awal') <p class="mt-1 text-xs font-semibold text-[#0B1405]">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3 flex justify-end">
                        <button type="submit" data-motion-press class="min-h-[42px] rounded-xl bg-[#8FD728] px-5 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]">
                            + Simpan Produk
                        </button>
                    </div>
                </form>
            </section>

            {{-- Tabel Produk --}}
            <section class="okcek-card rounded-2xl overflow-x-auto" data-lenis-prevent>
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-[#4A7C0E]/20 bg-[#EAFED6]/60 text-[11px] font-bold uppercase tracking-wider text-[#1F3D0D]">
                        <tr>
                            <th class="px-4 py-3">Produk</th>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Pemasok</th>
                            <th class="px-4 py-3">Stok / Min</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#4A7C0E]/15">
                        @forelse ($produkList as $produk)
                            <tr class="{{ session('saved_row_id') == $produk->id ? 'bg-[#EAFED6]/70' : '' }}">
                                <td class="px-4 py-3 font-semibold text-[#0B1405]">
                                    {{ $produk->nama }}
                                    <span class="block text-xs font-normal text-[#4A7C0E]">Satuan: {{ $produk->satuan }}</span>
                                </td>
                                <td class="px-4 py-3 text-[#1F3D0D]">{{ $produk->kategori?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-[#1F3D0D]">{{ $produk->supplier?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 font-bold text-[#0B1405] okcek-tabular">
                                    {{ $produk->stok_saat_ini }} / {{ $produk->stok_minimum }} {{ $produk->satuan }}
                                </td>
                                <td class="px-4 py-3 text-xs font-semibold text-[#1F3D0D]">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $produk->getAttribute('is_di_bawah_minimum') ? 'bg-[#0B1405]' : 'bg-[#8FD728]' }}" aria-hidden="true"></span>
                                        {{ $produk->getAttribute('is_di_bawah_minimum') ? 'Di bawah min.' : 'Aman' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('pemilik.produk.destroy', $produk) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-[#4A7C0E]/30 px-3 py-1.5 text-xs font-semibold text-[#0B1405] hover:bg-[#EAFED6]">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-[#4A7C0E]">
                                    Belum ada data produk yang cocok.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        @elseif ($tab === 'kategori')
            <section class="okcek-card rounded-2xl p-6 space-y-4">
                <h2 class="text-base font-bold text-[#0B1405]">Tambah Kategori Baru</h2>
                <form method="POST" action="{{ route('pemilik.kategori.store') }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <div class="flex-1 min-w-[220px]">
                        <label for="kategori-nama" class="block text-xs font-semibold text-[#1F3D0D] mb-1">Nama Kategori</label>
                        <input id="kategori-nama" name="nama" type="text" value="{{ old('nama') }}" required class="w-full min-h-[40px] rounded-xl border border-[#4A7C0E]/35 bg-white px-3 text-sm text-[#0B1405]">
                        @error('nama') <p class="mt-1 text-xs font-semibold text-[#0B1405]">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" data-motion-press class="min-h-[40px] rounded-xl bg-[#8FD728] px-5 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]">
                        + Simpan Kategori
                    </button>
                </form>
            </section>

            <section class="okcek-card rounded-2xl overflow-x-auto" data-lenis-prevent>
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-[#4A7C0E]/20 bg-[#EAFED6]/60 text-[11px] font-bold uppercase tracking-wider text-[#1F3D0D]">
                        <tr>
                            <th class="px-4 py-3">Nama Kategori</th>
                            <th class="px-4 py-3">Pemakaian Produk</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#4A7C0E]/15">
                        @forelse ($kategoriList as $kategori)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-[#0B1405]">{{ $kategori->nama }}</td>
                                <td class="px-4 py-3 text-xs font-semibold text-[#1F3D0D] okcek-tabular">
                                    {{ $kategori->produk_count > 0 ? "Dipakai {$kategori->produk_count} produk (Terkunci)" : 'Belum dipakai produk' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('pemilik.kategori.destroy', $kategori) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-[#4A7C0E]/30 px-3 py-1.5 text-xs font-semibold text-[#0B1405] hover:bg-[#EAFED6]">
                                            Hapus Kategori
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-8 text-center text-sm text-[#4A7C0E]">Belum ada kategori.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        @else
            <section class="okcek-card rounded-2xl p-6 space-y-4">
                <h2 class="text-base font-bold text-[#0B1405]">Tambah Pemasok Baru</h2>
                <form method="POST" action="{{ route('pemilik.supplier.store') }}" class="grid gap-3 sm:grid-cols-3 items-end">
                    @csrf
                    <div>
                        <label for="supplier-nama" class="block text-xs font-semibold text-[#1F3D0D] mb-1">Nama Pemasok</label>
                        <input id="supplier-nama" name="nama" type="text" value="{{ old('nama') }}" required class="w-full min-h-[40px] rounded-xl border border-[#4A7C0E]/35 bg-white px-3 text-sm text-[#0B1405]">
                        @error('nama') <p class="mt-1 text-xs font-semibold text-[#0B1405]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="supplier-kontak" class="block text-xs font-semibold text-[#1F3D0D] mb-1">Kontak (Opsional)</label>
                        <input id="supplier-kontak" name="kontak" type="text" value="{{ old('kontak') }}" class="w-full min-h-[40px] rounded-xl border border-[#4A7C0E]/35 bg-white px-3 text-sm text-[#0B1405]">
                    </div>
                    <div>
                        <button type="submit" data-motion-press class="min-h-[40px] rounded-xl bg-[#8FD728] px-5 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]">
                            + Simpan Pemasok
                        </button>
                    </div>
                </form>
            </section>

            <section class="okcek-card rounded-2xl overflow-x-auto" data-lenis-prevent>
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-[#4A7C0E]/20 bg-[#EAFED6]/60 text-[11px] font-bold uppercase tracking-wider text-[#1F3D0D]">
                        <tr>
                            <th class="px-4 py-3">Nama Pemasok</th>
                            <th class="px-4 py-3">Kontak</th>
                            <th class="px-4 py-3">Produk Dipasok</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#4A7C0E]/15">
                        @forelse ($supplierList as $supplier)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-[#0B1405]">{{ $supplier->nama }}</td>
                                <td class="px-4 py-3 text-[#1F3D0D]">{{ $supplier->kontak ?? '-' }}</td>
                                <td class="px-4 py-3 text-xs font-semibold text-[#1F3D0D] okcek-tabular">
                                    {{ $supplier->produk_count > 0 ? "Dipakai {$supplier->produk_count} produk (Terkunci)" : 'Belum memasok produk' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('pemilik.supplier.destroy', $supplier) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-[#4A7C0E]/30 px-3 py-1.5 text-xs font-semibold text-[#0B1405] hover:bg-[#EAFED6]">
                                            Hapus Pemasok
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-sm text-[#4A7C0E]">Belum ada pemasok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        @endif
    </div>
@endsection
