{{-- Aceptación obligatoria de los Términos y Condiciones al crear la cuenta. --}}
<label class="terms-check" for="terms_accepted">
    <input
        type="checkbox"
        id="terms_accepted"
        name="terms_accepted"
        value="1"
        @checked(old('terms_accepted'))
        required
    >
    <span>
        Acepto los
        <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener">Términos y Condiciones</a>
    </span>
</label>
