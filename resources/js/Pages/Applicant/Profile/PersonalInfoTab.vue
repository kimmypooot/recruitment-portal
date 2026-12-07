<template>
  <div class="space-y-5">

    <!-- Profile Photo + Linked Accounts (side by side) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100">
          <div class="w-9 h-9 rounded-lg bg-primary/10 flex items-center justify-center flex-shrink-0">
            <svg class="w-5 h-5 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
          </div>
          <div>
            <p class="text-sm font-semibold text-gray-900">Profile Photo</p>
            <p class="text-xs text-gray-500 mt-0.5">Passport-size, professional photo for your application</p>
          </div>
        </div>
        <div class="px-6 py-5 flex items-center gap-6">
          <div class="flex-shrink-0">
            <div class="relative w-28 h-28 rounded-full border-2 overflow-hidden flex items-center justify-center bg-gray-50"
              :class="photoPath ? 'border-primary/30' : 'border-dashed border-gray-300'">
              <div v-if="photoSaving || photoLoading || (!photoPath && googleAvatar && googleAvatarLoading)"
                class="absolute inset-0 bg-primary flex items-center justify-center z-10 rounded-full">
                <div class="w-8 h-8 border-4 border-white/30 border-t-white rounded-full animate-spin"></div>
              </div>
              <img v-if="photoPath" :src="photoUrl" @load="photoLoading = false" @error="photoLoading = false" class="w-full h-full object-cover" :class="photoSaving || photoLoading ? 'opacity-50' : ''" alt="Profile photo" />
              <img v-else-if="googleAvatar" :src="googleAvatar"
                @load="googleAvatarLoading = false" @error="googleAvatarLoading = false; googleAvatarFailed = true"
                v-show="!googleAvatarFailed"
                class="w-full h-full object-cover" :class="googleAvatarLoading ? 'opacity-50' : ''" alt="Google profile photo" />
              <svg v-if="!photoPath && (!googleAvatar || googleAvatarFailed)" class="w-10 h-10 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
              </svg>
            </div>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm font-medium text-gray-800">
              {{ photoPath ? 'Photo uploaded' : (googleAvatar && !googleAvatarFailed ? 'Using your Google photo' : 'No photo yet') }}
            </p>
            <p class="text-xs text-gray-500 mt-1 leading-relaxed">
              Use a recent photo with a plain background. Face the camera directly, no sunglasses or hats.
            </p>
            <button @click="$emit('open-photo-modal')"
              class="mt-3 inline-flex items-center gap-1.5 px-4 py-2 bg-primary hover:bg-primary-dark text-white text-xs font-semibold rounded-lg transition-colors">
              <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
              </svg>
              {{ photoPath ? 'Change Photo' : 'Upload Photo' }}
            </button>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100">
          <div class="w-9 h-9 rounded-lg bg-orange-50 flex items-center justify-center flex-shrink-0">
            <svg class="w-5 h-5 text-orange-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
            </svg>
          </div>
          <div>
            <p class="text-sm font-semibold text-gray-900">Linked Accounts</p>
            <p class="text-xs text-gray-500 mt-0.5">Connect your Google account for easier sign-in</p>
          </div>
        </div>
        <div class="px-6 py-5">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
              <svg class="w-8 h-8" viewBox="0 0 24 24">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 01-2.2 3.32v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.1z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
              </svg>
              <div>
                <p class="text-sm font-medium text-gray-900">Google</p>
                <p v-if="hasGoogle" class="text-xs text-gray-500">Connected</p>
                <p v-else class="text-xs text-gray-400">Not connected</p>
              </div>
            </div>
            <button v-if="!hasGoogle" @click="linkGoogle" :disabled="linking"
              class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold rounded-lg transition-colors"
              :class="linking ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-primary text-white hover:bg-primary-dark'">
              <svg v-if="linking" class="animate-spin h-3.5 w-3.5" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
              </svg>
              {{ linking ? 'Connecting…' : 'Connect' }}
            </button>
            <button v-else @click="unlinkGoogle" :disabled="unlinking"
              class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold rounded-lg border border-red-300 text-red-600 hover:bg-red-50 transition-colors"
              :class="unlinking ? 'opacity-50 cursor-not-allowed' : ''">
              {{ unlinking ? 'Disconnecting…' : 'Disconnect' }}
            </button>
          </div>
          <p v-if="linkError" class="mt-3 text-xs text-red-500">{{ linkError }}</p>
          <div class="mt-5 pt-5 border-t border-gray-100 grid grid-cols-2 gap-3">
            <button @click="showDeactivateModal = true"
              class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-semibold rounded-lg border border-amber-300 text-amber-700 hover:bg-amber-50 transition-colors">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
              </svg>
              Deactivate Account
            </button>
            <button @click="showDeleteModal = true"
              class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-semibold rounded-lg border border-red-300 text-red-600 hover:bg-red-50 transition-colors">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
              </svg>
              Delete Account
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Full name card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100">
        <div class="w-9 h-9 rounded-lg bg-primary/10 flex items-center justify-center flex-shrink-0">
          <svg class="w-5 h-5 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
          </svg>
        </div>
        <div>
          <p class="text-sm font-semibold text-gray-900">Full Name</p>
          <p class="text-xs text-gray-500 mt-0.5">Make sure this matches your government-issued ID</p>
        </div>
      </div>
      <div class="px-6 py-6 grid grid-cols-1 md:grid-cols-4 gap-x-6 gap-y-5">
        <div>
          <label for="pi-first-name" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">
            First Name <span class="text-red-500 normal-case">*</span>
          </label>
          <input id="pi-first-name" v-model="name.first_name" type="text" @blur="validateName('first_name')" @input="validateName('first_name')"
            aria-required="true" :aria-invalid="!!errors.first_name" :aria-describedby="errors.first_name ? 'pi-first-name-error' : null"
            class="w-full px-3 py-2.5 rounded-lg border text-sm text-gray-900 focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition"
            :class="errors.first_name ? 'border-red-400' : 'border-gray-300'" />
          <p v-if="errors.first_name" id="pi-first-name-error" class="mt-1 text-xs text-red-500">{{ errors.first_name }}</p>
        </div>
        <div>
          <label for="pi-middle-name" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">Middle Name</label>
          <input id="pi-middle-name" v-model="name.middle_name" type="text"
            class="w-full px-3 py-2.5 rounded-lg border border-gray-300 text-sm text-gray-900 focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition" />
        </div>
        <div>
          <label for="pi-last-name" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">
            Last Name <span class="text-red-500 normal-case">*</span>
          </label>
          <input id="pi-last-name" v-model="name.last_name" type="text" @blur="validateName('last_name')" @input="validateName('last_name')"
            aria-required="true" :aria-invalid="!!errors.last_name" :aria-describedby="errors.last_name ? 'pi-last-name-error' : null"
            class="w-full px-3 py-2.5 rounded-lg border text-sm text-gray-900 focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition"
            :class="errors.last_name ? 'border-red-400' : 'border-gray-300'" />
          <p v-if="errors.last_name" id="pi-last-name-error" class="mt-1 text-xs text-red-500">{{ errors.last_name }}</p>
        </div>
        <div>
          <label for="pi-suffix" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">Suffix</label>
          <select id="pi-suffix" v-model="name.suffix"
            class="w-full px-3 py-2.5 rounded-lg border border-gray-300 text-sm text-gray-900 bg-white focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition">
            <option value="">None</option>
            <option>Jr.</option>
            <option>Sr.</option>
            <option>II</option>
            <option>III</option>
            <option>IV</option>
          </select>
        </div>
      </div>
    </div>

    <!-- Personal details card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100">
        <div class="w-9 h-9 rounded-lg bg-primary/10 flex items-center justify-center flex-shrink-0">
          <svg class="w-5 h-5 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
          </svg>
        </div>
        <div>
          <p class="text-sm font-semibold text-gray-900">Personal Details</p>
          <p class="text-xs text-gray-500 mt-0.5">Gender, civil status, birthday, and religion</p>
        </div>
      </div>
      <div class="px-6 py-6 grid grid-cols-1 md:grid-cols-4 gap-x-6 gap-y-5">
        <div>
          <label for="pi-gender" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">
            Gender <span class="text-red-500 normal-case">*</span>
          </label>
          <select id="pi-gender" v-model="personal.gender" @blur="validate('gender')" @change="validate('gender')"
            aria-required="true" :aria-invalid="!!errors.gender" :aria-describedby="errors.gender ? 'pi-gender-error' : null"
            class="w-full px-3 py-2.5 rounded-lg border text-sm text-gray-900 bg-white focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition"
            :class="errors.gender ? 'border-red-400' : 'border-gray-300'">
            <option value="">— Select —</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
            <option value="LGBTQIA+">LGBTQIA+</option>
          </select>
          <p v-if="errors.gender" id="pi-gender-error" class="mt-1 text-xs text-red-500">{{ errors.gender }}</p>
        </div>

        <div>
          <label for="pi-civil-status" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">
            Civil Status <span class="text-red-500 normal-case">*</span>
          </label>
          <select id="pi-civil-status" v-model="personal.civil_status" @blur="validate('civil_status')" @change="validate('civil_status')"
            aria-required="true" :aria-invalid="!!errors.civil_status" :aria-describedby="errors.civil_status ? 'pi-civil-status-error' : null"
            class="w-full px-3 py-2.5 rounded-lg border text-sm text-gray-900 bg-white focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition"
            :class="errors.civil_status ? 'border-red-400' : 'border-gray-300'">
            <option value="">— Select —</option>
            <option value="Single">Single</option>
            <option value="Married">Married</option>
            <option value="Widowed">Widowed</option>
            <option value="Separated">Separated</option>
            <option value="Annulled">Annulled</option>
          </select>
          <p v-if="errors.civil_status" id="pi-civil-status-error" class="mt-1 text-xs text-red-500">{{ errors.civil_status }}</p>
        </div>

        <div>
          <label for="pi-birthday" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">
            Date of Birth <span class="text-red-500 normal-case">*</span>
          </label>
          <input id="pi-birthday" v-model="personal.birthday" type="date" @blur="validate('birthday')" @input="validate('birthday')"
            aria-required="true" :aria-invalid="!!errors.birthday" :aria-describedby="errors.birthday ? 'pi-birthday-error' : null"
            class="w-full px-3 py-2.5 rounded-lg border text-sm text-gray-900 focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition"
            :class="errors.birthday ? 'border-red-400' : 'border-gray-300'" />
          <p v-if="errors.birthday" id="pi-birthday-error" class="mt-1 text-xs text-red-500">{{ errors.birthday }}</p>
        </div>

        <div>
          <label for="pi-religion" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">Religion</label>
          <input id="pi-religion" v-model="personal.religion" type="text" placeholder="e.g. Roman Catholic"
            class="w-full px-3 py-2.5 rounded-lg border border-gray-300 text-sm text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition" />
        </div>
      </div>
    </div>

    <!-- Address card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100">
        <div class="w-9 h-9 rounded-lg bg-indigo-50 flex items-center justify-center flex-shrink-0">
          <svg class="w-5 h-5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
          </svg>
        </div>
        <div>
          <p class="text-sm font-semibold text-gray-900">Residential Address</p>
          <p class="text-xs text-gray-500 mt-0.5">Region, province, city/municipality, barangay</p>
        </div>
      </div>
      <div class="px-6 py-6">
        <!-- IMIS-linked: read-only display -->
        <div v-if="props.imisLinked" class="space-y-4">
          <div class="flex items-center gap-2 text-sm text-gray-500">
            <svg class="w-4 h-4 text-blue-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span class="font-medium text-blue-700">Synced from IMIS PDS</span>
            <span class="text-xs px-2 py-0.5 bg-blue-50 text-blue-700 rounded">Auto-filled</span>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
            <div>
              <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 mb-1">Region</p>
              <p class="text-gray-900">{{ addressDisplay.region || '—' }}</p>
            </div>
            <div>
              <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 mb-1">Province</p>
              <p class="text-gray-900">{{ addressDisplay.province || '—' }}</p>
            </div>
            <div>
              <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 mb-1">City / Municipality</p>
              <p class="text-gray-900">{{ addressDisplay.city_municipality || '—' }}</p>
            </div>
            <div>
              <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 mb-1">Barangay</p>
              <p class="text-gray-900">{{ addressDisplay.barangay || '—' }}</p>
            </div>
          </div>
          <p class="text-xs text-gray-500">To update your address, please update it in IMIS and re-import your profile.</p>
        </div>

        <!-- External applicant: editable dropdowns -->
        <div v-else class="grid grid-cols-1 md:grid-cols-4 gap-x-6 gap-y-5">
          <div>
            <label for="pi-region" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">
              Region <span class="text-red-500 normal-case">*</span>
            </label>
            <select id="pi-region" v-model="personal.region" @blur="validate('region')"
              aria-required="true" :aria-invalid="!!errors.region" :aria-describedby="errors.region ? 'pi-region-error' : null"
              class="w-full px-3 py-2.5 rounded-lg border text-sm text-gray-900 bg-white focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition"
              :class="errors.region ? 'border-red-400' : 'border-gray-300'">
              <option value="">— Select Region —</option>
              <option v-for="r in regionsData" :key="r.reg_code" :value="r.reg_code">{{ r.reg_name }}</option>
            </select>
            <p v-if="errors.region" id="pi-region-error" class="mt-1 text-xs text-red-500">{{ errors.region }}</p>
          </div>
          <div>
            <label for="pi-province" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">
              Province <span class="text-red-500 normal-case">*</span>
            </label>
            <select id="pi-province" v-model="personal.province" @blur="validate('province')"
              aria-required="true" :aria-invalid="!!errors.province" :aria-describedby="errors.province ? 'pi-province-error' : null"
              class="w-full px-3 py-2.5 rounded-lg border text-sm text-gray-900 bg-white focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition"
              :class="errors.province ? 'border-red-400' : 'border-gray-300'">
              <option value="">— Select Province —</option>
              <option v-for="p in availableProvinces" :key="p.prov_code" :value="p.prov_code">{{ p.prov_name }}</option>
            </select>
            <p v-if="errors.province" id="pi-province-error" class="mt-1 text-xs text-red-500">{{ errors.province }}</p>
          </div>
          <div>
            <label for="pi-city" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">
              City / Municipality <span class="text-red-500 normal-case">*</span>
            </label>
            <select id="pi-city" v-model="personal.city_municipality" @blur="validate('city_municipality')"
              aria-required="true" :aria-invalid="!!errors.city_municipality" :aria-describedby="errors.city_municipality ? 'pi-city-error' : null"
              class="w-full px-3 py-2.5 rounded-lg border text-sm text-gray-900 bg-white focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition"
              :class="errors.city_municipality ? 'border-red-400' : 'border-gray-300'">
              <option value="">— Select City/Municipality —</option>
              <option v-for="c in availableCities" :key="c.city_code" :value="c.city_code">{{ c.city_name }}</option>
            </select>
            <p v-if="errors.city_municipality" id="pi-city-error" class="mt-1 text-xs text-red-500">{{ errors.city_municipality }}</p>
          </div>
          <div>
            <label for="pi-barangay" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">
              Barangay <span class="text-red-500 normal-case">*</span>
            </label>
            <select id="pi-barangay" v-model="personal.barangay" @blur="validate('barangay')"
              aria-required="true" :aria-invalid="!!errors.barangay" :aria-describedby="errors.barangay ? 'pi-barangay-error' : null"
              class="w-full px-3 py-2.5 rounded-lg border text-sm text-gray-900 bg-white focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition"
              :class="errors.barangay ? 'border-red-400' : 'border-gray-300'">
              <option value="">— Select Barangay —</option>
              <option v-for="b in availableBarangays" :key="b.brgy_code" :value="b.brgy_code">{{ b.brgy_name }}</option>
            </select>
            <p v-if="errors.barangay" id="pi-barangay-error" class="mt-1 text-xs text-red-500">{{ errors.barangay }}</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Contact card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100">
        <div class="w-9 h-9 rounded-lg bg-green-50 flex items-center justify-center flex-shrink-0">
          <svg class="w-5 h-5 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
          </svg>
        </div>
        <div>
          <p class="text-sm font-semibold text-gray-900">Contact Information</p>
          <p class="text-xs text-gray-500 mt-0.5">Mobile number and email address</p>
        </div>
      </div>
      <div class="px-6 py-6 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-5">
        <div>
          <label for="pi-mobile" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">
            Mobile Number <span class="text-red-500 normal-case">*</span>
          </label>
          <input id="pi-mobile" v-model="personal.mobile_number" type="tel" placeholder="09XX XXX XXXX" @blur="validate('mobile_number')" @input="validate('mobile_number')"
            aria-required="true" :aria-invalid="!!errors.mobile_number" :aria-describedby="errors.mobile_number ? 'pi-mobile-error' : null"
            class="w-full px-3 py-2.5 rounded-lg border text-sm text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-primary focus:border-primary focus:outline-none transition"
            :class="errors.mobile_number ? 'border-red-400' : 'border-gray-300'" />
          <p v-if="errors.mobile_number" id="pi-mobile-error" class="mt-1 text-xs text-red-500">{{ errors.mobile_number }}</p>
        </div>
        <div>
          <label for="pi-email" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">Email Address</label>
          <div class="flex items-center gap-2">
            <input id="pi-email" :value="authEmail" type="email" disabled
              class="flex-1 px-3 py-2.5 rounded-lg border border-gray-200 bg-gray-50 text-sm text-gray-400 cursor-not-allowed" />
            <span v-if="emailVerified"
              class="inline-flex items-center gap-1 text-xs font-medium text-[#1877F2] flex-shrink-0">
              <span class="inline-flex items-center justify-center w-3.5 h-3.5 rounded-full bg-[#1877F2]">
                <svg class="w-2 h-2 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
              </span>
              Verified
            </span>
            <span v-else
              class="inline-flex items-center gap-1 text-xs font-medium text-gray-400 flex-shrink-0">
              <span class="inline-flex items-center justify-center w-3.5 h-3.5 rounded-full bg-gray-400">
                <svg class="w-2 h-2 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </span>
              Not Verified
            </span>
          </div>
          <p class="text-xs text-gray-400 mt-1.5">Set from your account — cannot be changed here.</p>
        </div>
      </div>
    </div>

  <!-- Deactivate Account Modal -->
  <BaseModal :show="showDeactivateModal" title="Deactivate Account" @close="showDeactivateModal = false">
        <div class="flex items-center gap-3 mb-4">
          <div class="w-10 h-10 rounded-full bg-amber-100 flex items-center justify-center flex-shrink-0">
            <svg class="w-5 h-5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
          </div>
          <div>
            <p class="text-lg font-semibold text-gray-900">Deactivate Account</p>
            <p class="text-sm text-gray-500">Temporarily disable your account</p>
          </div>
        </div>
        <div class="space-y-3 text-sm text-gray-600 mb-6">
          <p>When you deactivate your account:</p>
          <ul class="space-y-2 pl-4">
            <li class="flex items-start gap-2">
              <svg class="w-4 h-4 text-amber-500 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01"/></svg>
              <span>Your profile, applications, and all data will be preserved.</span>
            </li>
            <li class="flex items-start gap-2">
              <svg class="w-4 h-4 text-amber-500 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
              <span>You can reactivate at any time simply by signing back in.</span>
            </li>
          </ul>
        </div>
        <div class="flex gap-3 justify-end">
          <button @click="showDeactivateModal = false"
            class="px-4 py-2.5 text-sm font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
            Cancel
          </button>
          <button @click="deactivateAccount" :disabled="deactivating"
            class="px-4 py-2.5 text-sm font-semibold text-white rounded-lg transition-colors"
            :class="deactivating ? 'bg-amber-400 cursor-not-allowed' : 'bg-amber-600 hover:bg-amber-700'">
            <svg v-if="deactivating" class="animate-spin h-4 w-4 mx-auto" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            <span v-else>Deactivate</span>
          </button>
        </div>
  </BaseModal>

  <!-- Delete Account Modal -->
  <BaseModal :show="showDeleteModal" title="Delete Account" @close="closeDeleteModal">
        <div class="flex items-center gap-3 mb-4">
          <div class="w-10 h-10 rounded-full bg-red-100 flex items-center justify-center flex-shrink-0">
            <svg class="w-5 h-5 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
            </svg>
          </div>
          <div>
            <p class="text-lg font-semibold text-gray-900">Delete Account</p>
            <p class="text-sm text-gray-500">Permanently remove your account and data</p>
          </div>
        </div>
        <div class="space-y-3 text-sm text-gray-600 mb-6">
          <p>This action is <strong class="text-red-600">permanent and irreversible</strong>. When you delete your account:</p>
          <ul class="space-y-2 pl-4">
            <li class="flex items-start gap-2">
              <svg class="w-4 h-4 text-red-500 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
              <span>Your profile, applications, documents, and all associated data will be permanently deleted.</span>
            </li>
            <li class="flex items-start gap-2">
              <svg class="w-4 h-4 text-red-500 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
              <span>You will lose access to all your submitted applications and their records.</span>
            </li>
            <li class="flex items-start gap-2">
              <svg class="w-4 h-4 text-red-500 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
              <span>This cannot be undone — there is no recovery after deletion.</span>
            </li>
          </ul>
          <div class="mt-4 p-3 bg-red-50 rounded-lg border border-red-200">
            <p class="text-xs text-red-700">Please ensure you have downloaded any important information before proceeding.</p>
          </div>
          <div class="mt-4">
            <label class="block text-xs font-semibold text-gray-600 mb-1.5">Type <span class="font-mono text-red-600 bg-red-50 px-1 rounded">DELETE</span> to confirm</label>
            <input v-model="deleteConfirm" type="text" placeholder="DELETE"
              class="w-full px-3 py-2.5 rounded-lg border text-sm text-gray-900 focus:ring-2 focus:ring-red-500 focus:border-red-500 focus:outline-none transition text-center uppercase tracking-widest"
              :class="deleteConfirm === 'DELETE' ? 'border-red-500' : 'border-gray-300'" />
          </div>
          <div v-if="hasPassword" class="mt-3">
            <label class="block text-xs font-semibold text-gray-600 mb-1.5">Enter your password to confirm</label>
            <input v-model="deletePassword" type="password" placeholder="Password" autocomplete="current-password"
              class="w-full px-3 py-2.5 rounded-lg border border-gray-300 text-sm text-gray-900 focus:ring-2 focus:ring-red-500 focus:border-red-500 focus:outline-none transition" />
            <p v-if="deleteError" class="mt-1.5 text-xs text-red-600">{{ deleteError }}</p>
          </div>
        </div>
        <div class="flex gap-3 justify-end">
          <button @click="closeDeleteModal"
            class="px-4 py-2.5 text-sm font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
            Cancel
          </button>
          <button @click="deleteAccount" :disabled="deleting || !canDelete"
            class="px-4 py-2.5 text-sm font-semibold text-white rounded-lg transition-colors"
            :class="deleting || !canDelete ? 'bg-red-300 cursor-not-allowed' : 'bg-red-600 hover:bg-red-700'">
            <svg v-if="deleting" class="animate-spin h-4 w-4 mx-auto" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            <span v-else>Delete Permanently</span>
          </button>
        </div>
  </BaseModal>
  </div>
</template>

<script setup>
import { reactive, ref, computed, watch } from 'vue'
import api from '@/services/api'
import BaseModal from '@/Components/UI/BaseModal.vue'
import { useConfirm } from '@/composables/useConfirm'
import { navigateTo } from '@/utils/navigate'
import regionsData from '@/data/regions.json'
import provincesData from '@/data/provinces.json'
import citiesData from '@/data/cities.json'
const { confirm } = useConfirm()

const props = defineProps({
  name:        { type: Object, required: true },
  personal:    { type: Object, required: true },
  photoPath:   { type: String, default: '' },
  photoUrl:    { type: String, default: null },
  photoSaving: { type: Boolean, default: false },
  regions:     { type: Array,  default: () => [] },
  authEmail:   { type: String, default: '' },
  emailVerifiedAt: { type: [String, null], default: null },
  googleId:    { type: String, default: null },
  googleAvatar: { type: String, default: null },
  errors:      { type: Object, default: () => ({}) },
  imisLinked:  { type: Boolean, default: false },
})

const emit = defineEmits(['open-photo-modal', 'google-linked', 'google-unlinked'])

const photoLoading = ref(!!props.photoPath)
const googleAvatarLoading = ref(!!props.googleAvatar)
const googleAvatarFailed  = ref(false)

watch(() => props.photoPath, (val) => {
  if (val) photoLoading.value = true
})

const emailVerified = computed(() => !!props.emailVerifiedAt)
const hasGoogle = ref(!!props.googleId)
const linking = ref(false)
const unlinking = ref(false)
const linkError = ref('')
const showDeactivateModal = ref(false)
const showDeleteModal = ref(false)
const deactivating = ref(false)
const deleting = ref(false)
const deleteConfirm = ref('')
const deletePassword = ref('')
const deleteError = ref('')

// Whether the account has a self-set password (Google-created accounts don't
// until the user sets one). Falls back to true for stale cached user objects.
const hasPassword = computed(() => {
  try {
    return JSON.parse(localStorage.getItem('auth_user') ?? '{}').has_password !== false
  } catch {
    return true
  }
})

const canDelete = computed(() =>
  deleteConfirm.value === 'DELETE' && (!hasPassword.value || deletePassword.value.length > 0)
)

function closeDeleteModal() {
  showDeleteModal.value = false
  deleteConfirm.value = ''
  deletePassword.value = ''
  deleteError.value = ''
}

async function deactivateAccount() {
  deactivating.value = true
  try {
    await api.post('/account/deactivate')
    localStorage.removeItem('auth_token')
    localStorage.removeItem('auth_user')
    localStorage.removeItem('auth_remember')
    localStorage.removeItem('auth_token_created_at')
    showDeactivateModal.value = false
    navigateTo('/login')
  } catch {
    deactivating.value = false
  }
}

async function deleteAccount() {
  deleting.value = true
  deleteError.value = ''
  try {
    await api.delete('/account/delete', {
      data: hasPassword.value ? { password: deletePassword.value } : {},
    })
    localStorage.removeItem('auth_token')
    localStorage.removeItem('auth_user')
    localStorage.removeItem('auth_remember')
    localStorage.removeItem('auth_token_created_at')
    showDeleteModal.value = false
    navigateTo('/login')
  } catch (err) {
    deleteError.value = err.response?.data?.message || 'Failed to delete account.'
    deleting.value = false
  }
}

async function linkGoogle() {
  linking.value = true
  linkError.value = ''
  try {
    const { data } = await api.post('/auth/google/link')
    window.location.href = data.redirect_url
  } catch (err) {
    linkError.value = err.response?.data?.message || 'Failed to initiate linking.'
    linking.value = false
  }
}

async function unlinkGoogle() {
  const ok = await confirm('Disconnect your Google account? You can still sign in with your password.')
  if (!ok) return
  unlinking.value = true
  linkError.value = ''
  try {
    await api.post('/auth/google/unlink')
    hasGoogle.value = false
    const user = JSON.parse(localStorage.getItem('auth_user') ?? '{}')
    delete user.google_id
    delete user.google_avatar
    localStorage.setItem('auth_user', JSON.stringify(user))
  } catch (err) {
    linkError.value = err.response?.data?.message || 'Failed to disconnect.'
  } finally {
    unlinking.value = false
  }
}

// ── PSGC Cascading Data (codes as values, client-side filtering) ──────────────

const barangaysAll = ref([])

async function loadBarangays() {
  try {
    const res = await fetch('/data/barangays.json')
    if (!res.ok) return
    const raw = await res.json()
    barangaysAll.value = raw.sort((a, b) =>
      (a.brgy_name || '').localeCompare(b.brgy_name || '')
    )
  } catch {
    // silently fail — dropdown stays empty
  }
}
loadBarangays()

const collator = new Intl.Collator(undefined, { numeric: true, sensitivity: 'base' })

const availableProvinces = computed(() =>
  provincesData
    .filter(p => p.reg_code === props.personal.region)
    .sort((a, b) => collator.compare(a.prov_name, b.prov_name))
)

const availableCities = computed(() =>
  citiesData
    .filter(c => c.prov_code === props.personal.province)
    .sort((a, b) => collator.compare(a.city_name, b.city_name))
)

const availableBarangays = computed(() =>
  barangaysAll.value
    .filter(b => b.city_code === props.personal.city_municipality)
    .sort((a, b) => collator.compare(a.brgy_name, b.brgy_name))
)

/**
 * Display-friendly address for IMIS-linked users.
 * Looks up region name from region code using regionsData.
 */
const addressDisplay = computed(() => {
  const regionCode = props.personal.region
  const region = regionsData.find(r => r.reg_code === regionCode)
  return {
    region: region?.reg_name || regionCode || '',
    province: props.personal.province || '',
    city_municipality: props.personal.city_municipality || '',
    barangay: props.personal.barangay || '',
  }
})

watch(() => props.personal.region, () => {
  props.personal.province = ''
  props.personal.city_municipality = ''
  props.personal.barangay = ''
}, { flush: 'sync' })

watch(() => props.personal.province, () => {
  props.personal.city_municipality = ''
  props.personal.barangay = ''
}, { flush: 'sync' })

watch(() => props.personal.city_municipality, () => {
  props.personal.barangay = ''
}, { flush: 'sync' })

const fieldLabels = {
  gender: 'Gender',
  civil_status: 'Civil Status',
  birthday: 'Date of Birth',
  region: 'Region',
  province: 'Province',
  city_municipality: 'City/Municipality',
  barangay: 'Barangay',
  mobile_number: 'Mobile Number',
}

function validate(field) {
  if (!props.personal[field]) {
    props.errors[field] = `${fieldLabels[field] ?? field} is required.`
  } else {
    delete props.errors[field]
  }
}

const nameLabels = { first_name: 'First Name', last_name: 'Last Name' }

function validateName(field) {
  if (!props.name[field]?.trim()) {
    props.errors[field] = `${nameLabels[field] ?? field} is required.`
  } else {
    delete props.errors[field]
  }
}
</script>
