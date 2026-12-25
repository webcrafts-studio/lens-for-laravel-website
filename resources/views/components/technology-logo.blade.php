@props(['name'])
<img {{ $attributes->class(['technology-logo']) }} src="{{ asset('assets/brands/'.$name.'.svg') }}" width="24" height="24" alt="" data-technology-logo="{{ $name }}">
