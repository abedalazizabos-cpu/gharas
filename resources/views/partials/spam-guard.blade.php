{{-- Spam protection, see App\Support\SpamGuard. Hidden from people; screen readers skip it. --}}
<div class="d-none" aria-hidden="true"><label>الموقع <input name="website" tabindex="-1" autocomplete="off"></label></div>
<input type="hidden" name="_started" value="{{ \App\Support\SpamGuard::token() }}">
