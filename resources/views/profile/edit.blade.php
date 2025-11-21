@extends('layouts.app')

@section('content')
@php
  // ensure $lastGeocode exists to avoid "Undefined variable" errors
  $lastGeocode = $lastGeocode ?? null;
@endphp

<div class="container">
  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif

  @if($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0">
        @foreach($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" id="profile-form">
    @csrf
    @method('PUT')

    <!-- BASIC INFORMATION + PROFILE PICTURE -->
    <div class="row mb-5">
      <!-- Left: Basic Information -->
      <div class="col-md-7">
        <div class="mb-3">
          <label for="name" class="form-label">Name</label>
          <input id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
        </div>

        <div class="mb-3">
          <label for="email" class="form-label">Email (read-only)</label>
          <input id="email" name="email" value="{{ $user->email }}" class="form-control" readonly>
        </div>

        <div class="mb-3">
          <label for="phone_no" class="form-label">Phone</label>
          <input id="phone_no" name="phone_no" value="{{ old('phone_no', $user->phone_no) }}" class="form-control">
        </div>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label for="gender" class="form-label">Gender</label>
            <select id="gender" name="gender" class="form-select">
              <option value="">-- Select --</option>
              <option value="male"   {{ old('gender', $user->gender) == 'male' ? 'selected' : '' }}>Male</option>
              <option value="female" {{ old('gender', $user->gender) == 'female' ? 'selected' : '' }}>Female</option>
              <option value="other"  {{ old('gender', $user->gender) == 'other' ? 'selected' : '' }}>Other</option>
            </select>
          </div>

          <div class="col-md-6 mb-3">
            <label for="date_of_birth" class="form-label">Date of Birth</label>
            <input id="date_of_birth" type="date" name="date_of_birth"
              value="{{ old('date_of_birth', optional($user->date_of_birth)->format('Y-m-d')) }}"
              class="form-control">
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label for="city" class="form-label">City</label>
            <input id="city" name="city" value="{{ old('city', $user->city) }}" class="form-control">
          </div>

          <div class="col-md-6 mb-3">
            <label for="country" class="form-label">Country</label>
            <input id="country" name="country" value="{{ old('country', $user->country) }}" class="form-control">
          </div>
        </div>

        <!-- Hidden inputs for coordinates (will be updated by JS when geocode runs) -->
        <input type="hidden" id="lat" name="lat" value="{{ old('lat', optional($lastGeocode)->lat ?? $user->lat ?? '') }}">
        <input type="hidden" id="lng" name="lng" value="{{ old('lng', optional($lastGeocode)->lng ?? $user->lng ?? '') }}">

        <!-- Show coordinates -->
        <div class="mb-3">
          <label class="form-label">Coordinates</label>
          <div id="coords" class="border rounded p-2">
            @if(optional($lastGeocode)->lat && optional($lastGeocode)->lng)
              Lat: <span id="lat-display">{{ $lastGeocode->lat }}</span>,
              Lng: <span id="lng-display">{{ $lastGeocode->lng }}</span>
              <div class="text-muted small">Source: previous geocode</div>
            @elseif($user->lat && $user->lng)
              Lat: <span id="lat-display">{{ $user->lat }}</span>,
              Lng: <span id="lng-display">{{ $user->lng }}</span>
              <div class="text-muted small">Source: user record</div>
            @else
              <span id="lat-display">Not available</span>,
              <span id="lng-display"></span>
              <div class="text-muted small">Geocode will run only when you change City/Country.</div>
            @endif
          </div>
        </div>

        <!-- Basic additional fields -->
        <div class="row">
          <div class="col-md-6 mb-3">
            <label for="occupation" class="form-label">Occupation</label>
            <input id="occupation" name="occupation" value="{{ old('occupation', $details->occupation ?? '') }}" class="form-control">
          </div>
          <div class="col-md-6 mb-3">
            <label for="profile_private" class="form-label">Make profile private?</label>
            <select id="profile_private" name="profile_private" class="form-select w-auto">
              <option value="">No change</option>
              <option value="1" {{ old('profile_private', $details->profile_private ?? '') === 1 || old('profile_private', $details->profile_private ?? '') === '1' ? 'selected' : '' }}>Yes</option>
              <option value="0" {{ old('profile_private', $details->profile_private ?? '') === 0 || old('profile_private', $details->profile_private ?? '') === '0' ? 'selected' : '' }}>No</option>
            </select>
          </div>
        </div>

        <div class="mb-3">
          <label for="bio" class="form-label">Bio</label>
          <textarea id="bio" name="bio" rows="4" class="form-control">{{ old('bio', $details->bio ?? '') }}</textarea>
        </div>

      </div>

      <!-- Right: Profile Picture + Weather -->
      <div class="col-md-5 text-center">
        <h4 class="mb-3 fw-bold">Profile Picture</h4>
        <div class="mb-3">
          <img id="profile-preview"
              src="{{ $user->profile_picture ? asset('storage/' . $user->profile_picture) : asset('images/default-avatar.png') }}"
              alt="Profile Picture"
              class="img-fluid rounded"
              style="max-height:300px;">
        </div>

        <div class="mb-3">
          <label for="profile_picture" class="form-label">Upload Picture</label>
          <input id="profile_picture" type="file" name="profile_picture" accept="image/*" class="form-control">
        </div>

        <!-- Weather card (content injected by JS into #weather-content) -->
        <div class="card text-start mb-3">
          <div class="card-body" id="weather-content">
            <div class="text-muted">Loading weather…</div>
          </div>
        </div>

      </div>
    </div>

    <!-- PARTICIPATION CRITERIA -->
    <div class="row mb-4">
      <div class="col-12">
        <h4 class="mb-3 fw-bold">Participation Criteria</h4>
        <div class="mb-3">
          <label class="form-label d-block">
            Do you have any current or past medical conditions, physical limitations, injuries, or medications that may affect your ability to exercise safely or perform optimally — including but not limited to heart or lung conditions, high blood pressure, diabetes, asthma, joint or bone disorders, neurological issues, or mental health concerns?
          </label>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="has_medical_condition" id="has_medical_condition_yes" value="1"
              {{ (string) old('has_medical_condition', $details->has_medical_condition ?? '') === '1' ? 'checked' : '' }}>
            <label class="form-check-label" for="has_medical_condition_yes">Yes</label>
          </div>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="has_medical_condition" id="has_medical_condition_no" value="0"
              {{ (string) old('has_medical_condition', $details->has_medical_condition ?? '') === '0' ? 'checked' : '' }}>
            <label class="form-check-label" for="has_medical_condition_no">No</label>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label">If yes, please provide details</label>
          <textarea name="medical_condition_note" rows="3" class="form-control">{{ old('medical_condition_note', $details->medical_condition_note ?? '') }}</textarea>
        </div>
      </div>
    </div>

    <!-- FITNESS ACTIVITY -->
    <div class="row mb-4">
      <div class="col-12">
        <h4 class="mb-3 fw-bold">Fitness Activity</h4>

        <div class="mb-3">
          <label class="form-label">On a scale of 1 to 10, where 1 is very poor fitness and 10 is excellent fitness, how would you rate your current fitness level?</label>
          <select name="fitness_level" class="form-select w-auto">
            <option value="">Select</option>
            @for ($i = 1; $i <= 10; $i++)
              <option value="{{ $i }}" {{ (string) old('fitness_level', $details->fitness_level ?? '') === (string)$i ? 'selected' : '' }}>
                {{ $i }}
              </option>
            @endfor
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label d-block mb-2">Have you lost/gained more than 5kg in the past 6 months without trying?</label>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="weight_change_5kg" id="weight_change_yes" value="1"
              {{ (string) old('weight_change_5kg', $details->weight_change_5kg ?? '') === '1' ? 'checked' : '' }}>
            <label class="form-check-label" for="weight_change_yes">Yes</label>
          </div>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="weight_change_5kg" id="weight_change_no" value="0"
              {{ (string) old('weight_change_5kg', $details->weight_change_5kg ?? '') === '0' ? 'checked' : '' }}>
            <label class="form-check-label" for="weight_change_no">No</label>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label d-block mb-2">Are you currently regularly playing a sport?</label>
          <div class="d-flex flex-column gap-2">
            @php
              $sportOptions = [
                'never' => 'Never',
                '1-2' => '1–2 times per week',
                '3-4' => '3–4 times per week',
                '5+' => '5 or more times per week'
              ];
            @endphp

            @foreach ($sportOptions as $value => $label)
              <div class="form-check">
                <input
                  class="form-check-input"
                  type="radio"
                  name="sport_frequency"
                  id="sport_{{ $value }}"
                  value="{{ $value }}"
                  {{ old('sport_frequency', $details->sport_frequency ?? '') === $value ? 'checked' : '' }}
                >
                <label class="form-check-label" for="sport_{{ $value }}">{{ $label }}</label>
              </div>
            @endforeach
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label d-block mb-2">What motivates you to exercise or stay active? (Select all that apply)</label>
          <div class="d-flex flex-column gap-2">
            @php
              $mOptions = [
                'to be healthy in the long run' => 'To be healthy in the long run',
                'to feel better physically and mentally after working out' => 'To feel better physically and mentally after working out',
                'to improve my appearance' => 'To improve my appearance',
                'to Lose weight or maintain a healthy weight' => 'To Lose weight or maintain a healthy weight',
                'to build strength or muscle' => 'To build strength or muscle',
                'to improve flexibility, mobility or balance' => 'To improve flexibility, mobility or balance',
                'to have more energy during the day' => 'To have more energy during the day',
                'to manage or prevent medical conditions (e.g., diabetes, hypertension)' => 'To manage or prevent medical conditions (e.g., diabetes, hypertension)',
                'to improve sports performance or skills' => 'To improve sports performance or skills',
                'to relieve stress or improve mood' => 'To relieve stress or improve mood',
                'to be part of a community or social activity' => 'To be part of a community or social activity',
                'to establish a routine or sense of discipline' => 'To establish a routine or sense of discipline',
                'to improve sleep quality' => 'To improve sleep quality',
                'to feel more confident or empowered' => 'To feel more confident or empowered',
                'other (please specify) ' => 'Other (please specify) ',
              ];
            @endphp

            @foreach ($mOptions as $value => $label)
              <div class="form-check">
                <input
                  class="form-check-input"
                  type="checkbox"
                  name="motivations[]"
                  id="motivation_{{ $loop->index }}"
                  value="{{ $value }}"
                  {{ in_array($value, old('motivations', $details->motivations ?? [])) ? 'checked' : '' }}
                >
                <label class="form-check-label" for="motivation_{{ $value }}">{{ $label }}</label>
              </div>
            @endforeach
          </div>
        </div>

      </div>
    </div>

    <!-- NUTRITION & SUBSTANCES -->
    <div class="row mb-4">
      <div class="col-12">
        <h4 class="mb-3 fw-bold">Nutrition & Substances</h4>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Eating habits</label>
            <select name="eating_habits" class="form-select">
              <option value="">Select</option>
              <option value="very_healthy" {{ old('eating_habits', $details->eating_habits ?? '') === 'very_healthy' ? 'selected' : '' }}>Very healthy</option>
              <option value="moderately_healthy" {{ old('eating_habits', $details->eating_habits ?? '') === 'moderately_healthy' ? 'selected' : '' }}>Moderately healthy</option>
              <option value="unhealthy" {{ old('eating_habits', $details->eating_habits ?? '') === 'unhealthy' ? 'selected' : '' }}>Unhealthy</option>
            </select>
          </div>

          <div class="col-md-6 mb-3">
            <label class="form-label">Protein supplements</label>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="protein_supplements" id="protein_yes" value="1"
                {{ (string) old('protein_supplements', $details->protein_supplements ?? '') === '1' ? 'checked' : '' }}>
              <label class="form-check-label" for="protein_yes">Yes</label>
            </div>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="protein_supplements" id="protein_no" value="0"
                {{ (string) old('protein_supplements', $details->protein_supplements ?? '') === '0' ? 'checked' : '' }}>
              <label class="form-check-label" for="protein_no">No</label>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-md-4 mb-3">
            <label class="form-label">Alcohol frequency</label>
            <select name="alcohol_frequency" class="form-select">
              <option value="">Select</option>
              <option value="never" {{ old('alcohol_frequency', $details->alcohol_frequency ?? '') === 'never' ? 'selected' : '' }}>Never</option>
              <option value="weekly" {{ old('alcohol_frequency', $details->alcohol_frequency ?? '') === 'weekly' ? 'selected' : '' }}>Weekly</option>
              <option value="daily_one_two" {{ old('alcohol_frequency', $details->alcohol_frequency ?? '') === 'daily_one_two' ? 'selected' : '' }}>Daily (1-2)</option>
              <option value="many_days" {{ old('alcohol_frequency', $details->alcohol_frequency ?? '') === 'many_days' ? 'selected' : '' }}>Many days</option>
            </select>
          </div>

          <div class="col-md-4 mb-3">
            <label class="form-label">Smoking frequency</label>
            <select name="smoking_frequency" class="form-select">
              <option value="">Select</option>
              <option value="never" {{ old('smoking_frequency', $details->smoking_frequency ?? '') === 'never' ? 'selected' : '' }}>Never</option>
              <option value="occasionally" {{ old('smoking_frequency', $details->smoking_frequency ?? '') === 'occasionally' ? 'selected' : '' }}>Occasionally</option>
              <option value="daily" {{ old('smoking_frequency', $details->smoking_frequency ?? '') === 'daily' ? 'selected' : '' }}>Daily</option>
            </select>
          </div>

          <div class="col-md-4 mb-3">
            <label class="form-label">Caffeine frequency</label>
            <select name="caffeine_frequency" class="form-select">
              <option value="">Select</option>
              <option value="never" {{ old('caffeine_frequency', $details->caffeine_frequency ?? '') === 'never' ? 'selected' : '' }}>Never</option>
              <option value="occasionally" {{ old('caffeine_frequency', $details->caffeine_frequency ?? '') === 'occasionally' ? 'selected' : '' }}>Occasionally</option>
              <option value="daily" {{ old('caffeine_frequency', $details->caffeine_frequency ?? '') === 'daily' ? 'selected' : '' }}>Daily</option>
            </select>
          </div>
        </div>
      </div>
    </div>

    <!-- SLEEP & ENERGY -->
    <div class="row mb-4">
      <div class="col-12">
        <h4 class="mb-3 fw-bold">Sleep & Energy</h4>

        <div class="mb-3">
          <label class="form-label d-block">Do you get enough sleep on most days?</label>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="enough_sleep" id="enough_sleep_yes" value="1"
              {{ (string) old('enough_sleep', $details->enough_sleep ?? '') === '1' ? 'checked' : '' }}>
            <label class="form-check-label" for="enough_sleep_yes">Yes</label>
          </div>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="enough_sleep" id="enough_sleep_no" value="0"
              {{ (string) old('enough_sleep', $details->enough_sleep ?? '') === '0' ? 'checked' : '' }}>
            <label class="form-check-label" for="enough_sleep_no">No</label>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label">Do you often feel tired during the day?</label>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="often_tired" id="often_tired_yes" value="1"
              {{ (string) old('often_tired', $details->often_tired ?? '') === '1' ? 'checked' : '' }}>
            <label class="form-check-label" for="often_tired_yes">Yes</label>
          </div>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="often_tired" id="often_tired_no" value="0"
              {{ (string) old('often_tired', $details->often_tired ?? '') === '0' ? 'checked' : '' }}>
            <label class="form-check-label" for="often_tired_no">No</label>
          </div>
        </div>
      </div>
    </div>

    <!-- LEGAL / CONSENTS -->
    <div class="row mb-4">
      <div class="col-12">
        <h4 class="mb-3 fw-bold">Legal & Consent</h4>
        <div class="mb-3">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="consent_anonymized_data" name="consent_anonymized_data" value="1"
              {{ (string) old('consent_anonymized_data', $details->consent_anonymized_data ?? '') === '1' ? 'checked' : '' }}>
            <label class="form-check-label" for="consent_anonymized_data">
              I consent to my anonymized data being used for research and improvements.
            </label>
          </div>
        </div>

        <div class="mb-3 text-muted small">
          By updating your profile you confirm the information is accurate. This platform is not a substitute for professional medical advice.
        </div>
      </div>
    </div>

    <!-- HIDDEN METADATA (kept) -->
    <input type="hidden" name="last_ip" value="{{ request()->ip() }}">
    <input type="hidden" name="last_user_agent" value="{{ request()->header('User-Agent') }}">

    <!-- SUBMIT -->
    <div class="text-center mb-5">
      <button type="submit" class="btn btn-primary px-5">Update</button>
    </div>

  </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  // ---------- Profile picture preview ----------
  const inputFile = document.getElementById('profile_picture');
  const preview = document.getElementById('profile-preview');
  if (inputFile) {
    inputFile.addEventListener('change', function (e) {
      const file = e.target.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = ev => preview.src = ev.target.result;
      reader.readAsDataURL(file);
    });
  }

  // ---------- Geocoding (unchanged logic, but tidy) ----------
  const cityInput = document.getElementById('city');
  const countryInput = document.getElementById('country');
  const latInput = document.getElementById('lat');
  const lngInput = document.getElementById('lng');
  const latDisplay = document.getElementById('lat-display');
  const lngDisplay = document.getElementById('lng-display');

  let lastPlace = {!! json_encode(optional($lastGeocode)->place ?? trim(($user->city ?? '') . ',' . ($user->country ?? ''))) !!};
  lastPlace = lastPlace ? lastPlace.trim() : '';

  function buildPlace() {
    const c = cityInput && cityInput.value ? cityInput.value.trim() : '';
    const co = countryInput && countryInput.value ? countryInput.value.trim() : '';
    if (c && co) return `${c}, ${co}`;
    if (c) return c;
    if (co) return co;
    return '';
  }

  function onPlaceChange() {
    const newPlace = buildPlace();
    if (!newPlace) return;
    if (newPlace === lastPlace) return;
    if (latDisplay) latDisplay.textContent = 'Looking up...';
    if (lngDisplay) lngDisplay.textContent = '';
    fetch("{{ route('profile.geocode') }}", {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name=\"csrf-token\"]').getAttribute('content'),
        'Accept': 'application/json'
      },
      body: JSON.stringify({ place: newPlace })
    })
    .then(async res => {
      const data = await res.json().catch(()=>({}));
      if (!res.ok) throw data;
      return data;
    })
    .then(data => {
      if (data.status === 'ok') {
        lastPlace = newPlace;
        if (latInput) latInput.value = data.lat ?? '';
        if (lngInput) lngInput.value = data.lng ?? '';
        if (latDisplay) latDisplay.textContent = data.lat ?? 'N/A';
        if (lngDisplay) lngDisplay.textContent = data.lng ?? 'N/A';
      } else {
        if (latDisplay) latDisplay.textContent = 'Error';
        if (lngDisplay) lngDisplay.textContent = '';
        console.error('Geocode error', data);
      }
    })
    .catch(err => {
      console.error('Geocode fetch error', err);
      if (latDisplay) latDisplay.textContent = 'Error';
      if (lngDisplay) lngDisplay.textContent = '';
    });
  }

  if (cityInput) {
    cityInput.addEventListener('blur', onPlaceChange);
    cityInput.addEventListener('keydown', function(e){ if (e.key === 'Enter') { e.preventDefault(); onPlaceChange(); }});
  }
  if (countryInput) {
    countryInput.addEventListener('blur', onPlaceChange);
    countryInput.addEventListener('keydown', function(e){ if (e.key === 'Enter') { e.preventDefault(); onPlaceChange(); }});
  }

  const form = document.getElementById('profile-form');
  if (form) {
    form.addEventListener('submit', function (e) {
      const currentPlace = buildPlace();
      if (currentPlace && currentPlace !== lastPlace) {
        e.preventDefault();
        fetch("{{ route('profile.geocode') }}", {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name=\"csrf-token\"]').getAttribute('content'),
            'Accept': 'application/json'
          },
          body: JSON.stringify({ place: currentPlace })
        })
        .then(async res => {
          const data = await res.json().catch(()=>({}));
          if (!res.ok) throw data;
          return data;
        })
        .then(data => {
          if (data.status === 'ok') {
            if (latInput) latInput.value = data.lat ?? '';
            if (lngInput) lngInput.value = data.lng ?? '';
            lastPlace = currentPlace;
          }
        })
        .catch(()=>{})
        .finally(()=> { form.submit(); });
      }
    });
  }

  // ---------- Weather rendering helper ----------
  function renderWeatherCard(w) {
    const cont = document.getElementById('weather-content');
    if (!cont) return;
    if (!w || w.error) {
      cont.innerHTML = '<div class="text-muted">Unable to load weather.</div>';
      return;
    }

    const iconHtml = w.icon ? `<img src="https://openweathermap.org/img/wn/${w.icon}@2x.png" alt="icon" style="width:48px;height:48px;margin-right:8px;">` : '';
    const temp = (w.temperature_c !== null && w.temperature_c !== undefined) ? `${w.temperature_c}°C` : '--';
    const desc = w.condition_desc ? (w.condition_desc.charAt(0).toUpperCase() + w.condition_desc.slice(1)) : 'Unknown';
    const humidity = (w.humidity !== null && w.humidity !== undefined) ? `${w.humidity}%` : '—';
    const precip = (w.precip_mm_1h !== null && w.precip_mm_1h !== undefined) ? `${parseFloat(w.precip_mm_1h).toFixed(1)} mm` : '—';
    const precipLabel = w.precip_type ? ` (${w.precip_type})` : '';
    const updated = w.fetched_at ? w.fetched_at : new Date().toISOString();

    cont.innerHTML = `
      <div class="d-flex align-items-center">
        ${iconHtml}
        <div>
          <div style="font-size:1.25rem;font-weight:600;">${temp}</div>
          <div style="font-size:0.95rem;color:#666;">${desc}</div>
          <div style="font-size:0.90rem;color:#444;margin-top:6px;">
            Humidity: <strong>${humidity}</strong> · Precipitation: <strong>${precip}${precipLabel}</strong>
          </div>
          <div style="font-size:0.80rem;color:#888;margin-top:4px;">Updated: ${updated}</div>
        </div>
      </div>
    `;
  }

  // ---------- Fetch weather from your Laravel endpoint ----------
  function getCityCountry() {
    const cEl = document.getElementById('city');
    const coEl = document.getElementById('country');
    return {
      city: cEl ? cEl.value.trim() : '',
      country: coEl ? coEl.value.trim() : ''
    };
  }

  function fetchWeather() {
    const loc = getCityCountry();
    const qs = new URLSearchParams();
    if (loc.city) qs.append('city', loc.city);
    if (loc.country) qs.append('country', loc.country);

    const url = "{{ route('profile.weather.json') }}" + (qs.toString() ? '?' + qs.toString() : '');
    fetch(url, {
      method: 'GET',
      credentials: 'same-origin',
      headers: {'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}
    })
    .then(async r => {
      const json = await r.json().catch(()=>({}));
      if (!r.ok) throw {status: r.status, body: json};
      return json;
    })
    .then(j => {
      if (j && j.weather) renderWeatherCard(j.weather);
      else renderWeatherCard({error: 'no-data'});
    })
    .catch(err => {
      console.error('Weather fetch failed', err);
      const cont = document.getElementById('weather-content');
      if (cont) cont.innerHTML = '<div class="text-muted">Unable to load weather.</div>';
    });
  }

  // initial load + hourly refresh
  fetchWeather();
  setInterval(fetchWeather, 60 * 60 * 1000);
});
</script>
@endpush

@endsection
