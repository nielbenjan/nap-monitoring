@php
    $application = $getRecord();
    $groups = [
        'address_sketch' => 'Address sketch',
        'identity_files' => 'Proof of identity',
        'billing_files' => 'Proof of billing',
    ];
    $imageExtensions = ['jpg', 'jpeg', 'png', 'gif'];
    $hasDocuments = false;
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    @foreach ($groups as $group => $label)
        @foreach (($application->document_paths[$group] ?? []) as $index => $path)
            @php
                if (! is_string($path)) continue;
                $hasDocuments = true;
                $isImage = in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), $imageExtensions, true);
                $downloadUrl = route('subscriber-applications.documents.download', [$application, $group, $index]);
                $previewUrl = route('subscriber-applications.documents.preview', [$application, $group, $index]);
            @endphp

            <article class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-white/10 dark:bg-gray-900">
                @if ($isImage)
                    <a href="{{ $previewUrl }}" target="_blank" rel="noopener" class="block bg-gray-50 dark:bg-gray-950">
                        <img src="{{ $previewUrl }}" alt="{{ $label }} {{ $index + 1 }}" loading="lazy" class="h-56 w-full object-contain" />
                    </a>
                @else
                    <div class="flex h-28 items-center justify-center bg-gray-50 text-sm text-gray-500 dark:bg-gray-950 dark:text-gray-400">
                        Preview unavailable for this file type
                    </div>
                @endif
                <div class="flex items-center justify-between gap-3 px-4 py-3">
                    <span class="text-sm font-medium text-gray-950 dark:text-white">{{ $label }} {{ $index + 1 }}</span>
                    <a href="{{ $downloadUrl }}" class="text-sm font-semibold text-primary-600 hover:underline dark:text-primary-400">Download</a>
                </div>
            </article>
        @endforeach
    @endforeach

    @if (is_string($application->signature_path) && $application->signature_path !== '')
        @php $hasDocuments = true; @endphp
        <article class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-white/10 dark:bg-gray-900">
            <a href="{{ route('subscriber-applications.signature.preview', $application) }}" target="_blank" rel="noopener" class="block bg-white">
                <img src="{{ route('subscriber-applications.signature.preview', $application) }}" alt="Subscriber signature" loading="lazy" class="h-56 w-full object-contain" />
            </a>
            <div class="px-4 py-3 text-sm font-medium text-gray-950 dark:text-white">Subscriber signature</div>
        </article>
    @endif

    @unless ($hasDocuments)
        <p class="text-sm text-gray-500 dark:text-gray-400">No documents were uploaded with this application.</p>
    @endunless
</div>
