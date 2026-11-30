@if(!empty($klActiveVisit))
<script>
    window.__KL_VISIT__ = @json($klActiveVisit);
</script>
<script src="{{ asset('assets/js/visitor-tracker.js') }}?v={{ file_exists(public_path('assets/js/visitor-tracker.js')) ? filemtime(public_path('assets/js/visitor-tracker.js')) : '1' }}" defer></script>
@endif
