@php
    $school = $school ?? [
        'name' => 'Trường Thực Hành Sư Phạm',
        'address' => 'Thành phố Trà Vinh',
        'phone' => 'Chưa có thông tin',
    ];
    $actions = collect($actions ?? [])->filter(fn ($action) => filled($action['label'] ?? null))->values();
    $headerMeta = collect($headerMeta ?? [])->filter(fn ($meta) => filled($meta['label'] ?? null))->values();
    $rows = collect($rows ?? [])->values();
    $summaryRows = collect($summaryRows ?? [])->values();
    $qrCard = $qrCard ?? null;
    $layoutVariant = $layoutVariant ?? 'default';
    $qrPosition = $qrPosition ?? 'aside';
@endphp

<div class="document-wrapper">
    @if($actions->isNotEmpty())
        <div class="document-actions">
            @foreach($actions as $action)
                @php
                    $variantClass = ($action['variant'] ?? 'primary') === 'secondary'
                        ? 'document-action document-action--secondary'
                        : 'document-action';
                @endphp

                @if(($action['type'] ?? 'link') === 'button')
                    <button
                        type="button"
                        class="{{ $variantClass }}"
                        @if(filled($action['onclick'] ?? null)) onclick="{{ $action['onclick'] }}" @endif
                    >
                        {{ $action['label'] }}
                    </button>
                @else
                    <a
                        href="{{ $action['href'] ?? '#' }}"
                        class="{{ $variantClass }}"
                        @if(filled($action['target'] ?? null)) target="{{ $action['target'] }}" @endif
                        @if(filled($action['rel'] ?? null)) rel="{{ $action['rel'] }}" @endif
                    >
                        {{ $action['label'] }}
                    </a>
                @endif
            @endforeach
        </div>
    @endif

    <div class="document-sheet{{ $layoutVariant === 'compact' ? ' document-sheet--compact' : '' }}">
        <div class="document-header">
            <div class="document-school">
                <div class="document-school-name">{{ $school['name'] }}</div>
                <div class="document-school-line">Địa chỉ: {{ $school['address'] }}</div>
                <div class="document-school-line">Điện thoại: {{ $school['phone'] }}</div>
            </div>

            @if($headerMeta->isNotEmpty() || (filled($qrCard) && $qrPosition !== 'bottom'))
                <div class="document-aside">
                    @if($headerMeta->isNotEmpty())
                        <div class="document-meta-card">
                            @foreach($headerMeta as $meta)
                                <div class="document-meta-row">
                                    <span class="document-meta-label">{{ $meta['label'] }}</span>
                                    <div class="document-meta-value">{{ $meta['value'] }}</div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if(filled($qrCard) && $qrPosition !== 'bottom')
                        @php
                            $cardState = $qrCard['state'] ?? 'default';
                            $cardClass = $cardState === 'success'
                                ? 'document-qr-card document-qr-card--success'
                                : ($cardState === 'warning'
                                    ? 'document-qr-card document-qr-card--warning'
                                    : 'document-qr-card');
                        @endphp
                        <div class="{{ $cardClass }}">
                            @if(filled($qrCard['image'] ?? null))
                                <img src="{{ $qrCard['image'] }}" alt="{{ $qrCard['alt'] ?? 'QR thanh toán' }}" loading="lazy" decoding="async">
                            @endif
                            @if(filled($qrCard['title'] ?? null))
                                <div class="document-qr-title">{{ $qrCard['title'] }}</div>
                            @endif
                            @foreach(collect($qrCard['lines'] ?? [])->filter() as $line)
                                <div class="document-qr-line">{{ $line }}</div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <div class="document-title-block">
            <h1 class="document-title">{{ $documentTitle }}</h1>
            @if(filled($documentSubtitle ?? null))
                <div class="document-subtitle">{{ $documentSubtitle }}</div>
            @endif
        </div>

        <div class="document-info">
            @foreach(collect($infoLines ?? [])->filter() as $line)
                <p class="document-info-line">- {{ $line }}</p>
            @endforeach
        </div>

        @if(filled($itemCountLabel ?? null))
            <div class="document-count">{{ $itemCountLabel }}</div>
        @endif

        <div class="document-table-wrap">
            <table class="document-table">
                <thead>
                    <tr>
                        <th class="document-col-stt">STT</th>
                        <th>Nội dung</th>
                        <th class="document-col-note">Ghi chú</th>
                        <th class="document-col-money">Số tiền</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td class="document-col-stt">{{ $row['index'] ?? $loop->iteration }}</td>
                            <td>
                                @foreach(collect($row['content_lines'] ?? [])->filter() as $contentLine)
                                    <div class="document-content-line">{{ $contentLine }}</div>
                                @endforeach
                            </td>
                            <td class="document-col-note">
                                @foreach(collect($row['note_lines'] ?? [])->filter() as $noteLine)
                                    <div class="document-note-line">{{ $noteLine }}</div>
                                @endforeach
                            </td>
                            <td class="document-col-money">{{ $row['amount_label'] ?? '0' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if($summaryRows->isNotEmpty())
                <div class="document-summary">
                    <table class="document-summary-table">
                        @foreach($summaryRows as $summaryRow)
                            <tr class="{{ !empty($summaryRow['is_total']) ? 'is-total' : '' }}">
                                <td>{{ $summaryRow['label'] }}</td>
                                <td>{{ $summaryRow['value'] }}</td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif

            @if(filled($amountInWords ?? null))
                <div class="document-words">
                    - <strong>Viết bằng chữ:</strong> {{ $amountInWords }}
                </div>
            @endif
        </div>

        @if(filled($qrCard) && $qrPosition === 'bottom')
            @php
                $cardState = $qrCard['state'] ?? 'default';
                $cardClass = $cardState === 'success'
                    ? 'document-qr-card document-qr-card--success'
                    : ($cardState === 'warning'
                        ? 'document-qr-card document-qr-card--warning'
                        : 'document-qr-card');
            @endphp
            <div class="document-bottom">
                <div class="document-bottom-qr">
                    <div class="{{ $cardClass }}">
                        @if(filled($qrCard['image'] ?? null))
                            <img src="{{ $qrCard['image'] }}" alt="{{ $qrCard['alt'] ?? 'QR thanh toán' }}" loading="lazy" decoding="async">
                        @endif
                        @if(filled($qrCard['title'] ?? null))
                            <div class="document-qr-title">{{ $qrCard['title'] }}</div>
                        @endif
                        @foreach(collect($qrCard['lines'] ?? [])->filter() as $line)
                            <div class="document-qr-line">{{ $line }}</div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        @if(filled($warning ?? null))
            <div class="document-warning">{{ $warning }}</div>
        @endif

        @if(filled($footer ?? null))
            <div class="document-footer">{{ $footer }}</div>
        @endif
    </div>
</div>
