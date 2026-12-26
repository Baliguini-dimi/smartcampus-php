<table class="head">
    <tr>
        <td><strong>{{ $school['name'] }}</strong><br><span class="small">{{ implode(', ', array_filter([$school['address'] ?? null, $school['city'] ?? null])) }}<br>{{ implode(' · ', array_filter([$school['phone'] ?? null, $school['email'] ?? null])) }}</span></td>
        @isset($document)<td class="right small">N° {{ $document->number }}<br>Émis le {{ $document->created_at->format('d/m/Y') }}</td>@endisset
    </tr>
</table>
