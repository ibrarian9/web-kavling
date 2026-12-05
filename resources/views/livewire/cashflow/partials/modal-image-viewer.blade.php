<!-- Foto Struk & PDF Resi Viewer Modal (Arus Kas) -->
<x-media-viewer-modal 
    :show="$showImageModal ?? false" 
    :type="$imageModalType ?? 'image'" 
    :url="$imageModalUrl ?? ''" 
    :title="$imageModalTitle ?? 'Bukti Resi Transaksi'" 
    closeAction="closeImageModal" 
/>
