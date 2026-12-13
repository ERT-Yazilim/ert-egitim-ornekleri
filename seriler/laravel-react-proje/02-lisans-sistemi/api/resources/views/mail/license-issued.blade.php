Merhaba,

{{ $license->product->name }} satın aldığınız için teşekkürler. Lisans anahtarınız:

{{ $key }}

Bu anahtarla {{ $license->max_activations }} alan adında etkinleştirme yapabilirsiniz.
@if ($license->expires_at)
Lisansınız {{ $license->expires_at->translatedFormat('j F Y') }} tarihine kadar geçerlidir.
@endif

Anahtarı kimseyle paylaşmayın. Kaybederseniz sipariş numaranızla ({{ $license->order_ref }}) bize yazın.
