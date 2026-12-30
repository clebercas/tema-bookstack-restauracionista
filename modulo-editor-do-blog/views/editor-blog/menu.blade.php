@if(\EditorBlog::permitido())
    <a href="{{ url('/blog') }}">@icon('edit')Blog</a>
@endif
