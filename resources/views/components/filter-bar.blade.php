@props([
    'searchPlaceholder' => 'ابحث...',
    'filters' => [],
    'sortOptions' => [],
    'route' => '#'
])

<div class="tk-card mb-2">
    <form action="{{ $route }}" method="GET" class="flex flex-col md:flex-row flex-wrap gap-3.5 text-sm items-end md:items-center">

        <!-- Search -->
        <div class="flex-grow w-full md:w-auto min-w-[240px]">
            <label class="block text-xs font-bold text-[#55507A] mb-1.5">البحث المباشر</label>
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute right-4 top-1/2 -translate-y-1/2 text-[#55507A]"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ $searchPlaceholder }}" class="tk-field w-full pr-10 rounded-full">
            </div>
        </div>

        <!-- Custom Filters -->
        @foreach($filters as $fieldName => $filterData)
        <div class="w-full md:w-auto min-w-[160px]">
            <label class="block text-xs font-bold text-[#55507A] mb-1.5">{{ $filterData['label'] ?? 'تصفية' }}</label>
            <select name="{{ $fieldName }}" class="tk-field w-full font-bold" onchange="this.form.submit()">
                <option value="all">الكل</option>
                @foreach($filterData['options'] as $val => $text)
                <option value="{{ $val }}" {{ request($fieldName) === (string)$val ? 'selected' : '' }}>{{ $text }}</option>
                @endforeach
            </select>
        </div>
        @endforeach

        <!-- Sorting -->
        @if(!empty($sortOptions))
        <div class="w-full md:w-auto flex gap-2 min-w-[220px]">
            <div class="flex-grow">
                <label class="block text-xs font-bold text-[#55507A] mb-1.5">ترتيب حسب</label>
                <select name="sort_by" class="tk-field w-full font-bold" onchange="this.form.submit()">
                    <option value="">الترتيب الافتراضي</option>
                    @foreach($sortOptions as $val => $text)
                    <option value="{{ $val }}" {{ request('sort_by') === (string)$val ? 'selected' : '' }}>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-28">
                <label class="block text-xs font-bold text-[#55507A] mb-1.5">الاتجاه</label>
                <select name="sort_dir" class="tk-field w-full font-bold" onchange="this.form.submit()">
                    <option value="desc" {{ request('sort_dir', 'desc') === 'desc' ? 'selected' : '' }}>تنازلي</option>
                    <option value="asc" {{ request('sort_dir') === 'asc' ? 'selected' : '' }}>تصاعدي</option>
                </select>
            </div>
        </div>
        @endif

        <!-- Actions -->
        <div class="w-full md:w-auto flex gap-2">
            <div class="hidden md:block w-full h-[22px]"></div>

            <button type="submit" class="tk-btn flex-1 md:flex-none">
                <i class="fa-solid fa-filter text-xs"></i>
                <span>تطبيق</span>
            </button>

            @if(count(request()->except(['page'])) > 0)
            <a href="{{ $route }}" class="tk-btn soft px-4" title="إلغاء الفلاتر">
                <i class="fa-solid fa-rotate-left"></i>
            </a>
            @endif
        </div>
    </form>
</div>
