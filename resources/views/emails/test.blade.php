@extends('emails.layout')

@section('title', 'FreeNetly test email')

@section('content')
    <p>This is a test email from FreeNetly.</p>
    <p>If you can read this message, your mail settings work.</p>
    <p><a href="{{ $url }}" style="color:#068fff;">Open the website</a></p>
@endsection
