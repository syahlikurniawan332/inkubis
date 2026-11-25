<script setup>
import InputError from '@/Components/InputError.vue'
import RegistrationDocumentRequirements from '@/Components/RegistrationDocumentRequirements.vue'
import { ref } from 'vue'
import { Head, useForm, usePage } from '@inertiajs/vue3'

const props = defineProps({
      program: Object,
      businessClusters: { type: Array, default: () => [] },
      documentRequirements: { type: Array, default: () => [] },
})

const page = usePage()

const systemData = {
  programName: props.program?.inkubis?.nama_program || '',
  programStage: props.program?.inkubis?.stage?.tahapan_inkubasi || '',
  userName: page.props.auth.user.name
}

const formData = useForm({
  namaTenant: '',
  jenisProduk: '',
  deskripsi: '',
  email: page.props.auth.user.email || '',
  noHp: '',
  dokumen: null
})

const fileName = ref('')

const handleFileUpload = (event) => {
  const file = event.target.files[0]
  if (file) {
    formData.dokumen = file
    fileName.value = file.name
  }
}

const goBack = () => {



  window.location.href = route('welcome')
}

const handleSubmit = () => {
  if (formData.processing) return;
  formData.post(route('form-pendaftaran.submit', props.program.id),{
    forceFormData: true,
  })

}
</script>

<template>
  <Head title="Pendaftaran Calon Tenant" />
  <div class="min-h-screen bg-gray-50 py-8 px-4 sm:px-6 lg:px-8">
    <div class="max-w-3xl mx-auto">
      
      <button @click="goBack" class="group flex items-center text-gray-600 hover:text-[#0b796a] mb-6 transition-colors duration-200">
        <div class="bg-white p-2 rounded-full shadow-sm group-hover:shadow-md mr-3 border border-gray-100">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
          </svg>
        </div>
        <span class="font-medium text-sm uppercase tracking-wider">Kembali ke Halaman Depan</span>
      </button>

      <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="bg-[#0b796a] p-6 text-white">
          <p class="text-xs font-black uppercase tracking-[0.18em] text-teal-200">Pendaftaran program</p>
          <h1 class="mt-1 text-2xl font-black">Form Pendaftaran Calon Tenant</h1>
          <p class="mt-2 text-sm text-teal-100">Lengkapi data usaha dan siapkan paket berkas sebelum mengirim pendaftaran.</p>
        </div>

        <form @submit.prevent="handleSubmit" class="p-8 space-y-6"><InputError :message="formData.errors.pendaftaran" />
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-gray-100 p-3 rounded-lg border border-gray-200">
              <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-tighter">Program Inkubator</label>
              <p class="text-sm font-semibold text-gray-700 leading-tight">{{ systemData.programName }}</p>
              <p class="mt-1 text-xs font-bold text-teal-700">{{ systemData.programStage }}</p>
            </div>
            <div class="bg-gray-100 p-3 rounded-lg border border-gray-200">
              <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-tighter">Login Sebagai</label>
              <p class="text-sm font-semibold text-gray-700">{{ systemData.userName }}</p>
            </div>
          </div>

          <hr class="border-gray-100" />

          <div class="space-y-4">
            <div><p class="text-xs font-black uppercase tracking-[0.16em] text-teal-700">Bagian 1</p><h2 class="mt-1 text-lg font-black text-slate-900">Data usaha dan kontak</h2></div>
            <div>
              <label for="registration-namaTenant" class="block text-sm font-black text-gray-800 mb-1">Nama Tenant / Usaha</label>
              <input id="registration-namaTenant" v-model="formData.namaTenant" type="text" required 
                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#14a38f] focus:border-transparent outline-none transition"
                placeholder="Contoh: CV. Berdikari Digital"><InputError :message="formData.errors.namaTenant" />
            </div>

            <div>
              <label for="registration-jenisProduk" class="block text-sm font-black text-gray-800 mb-1">Jenis Produk</label>
              <select id="registration-jenisProduk" v-model="formData.jenisProduk" required
                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#14a38f] outline-none transition">
                <option value="" disabled>Pilih Kategori Produk</option>
                <option v-for="cluster in businessClusters" :key="cluster" :value="cluster">{{ cluster }}</option>
              </select><InputError :message="formData.errors.jenisProduk" />
            </div>

            <div>
              <label for="registration-deskripsi" class="block text-sm font-black text-gray-800 mb-1">Deskripsi Singkat Produk</label>
              <textarea id="registration-deskripsi" v-model="formData.deskripsi" rows="3" required
                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#14a38f] outline-none transition"
                placeholder="Jelaskan inovasi atau manfaat produk Anda..."></textarea><InputError :message="formData.errors.deskripsi" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label for="registration-email" class="block text-sm font-black text-gray-800 mb-1">Email Bisnis</label>
                <input id="registration-email" v-model="formData.email" type="email" required
                  class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#14a38f] outline-none transition"
                  placeholder="kontak@bisnis.com"><InputError :message="formData.errors.email" />
              </div>
              <div>
                <label for="registration-noHp" class="block text-sm font-black text-gray-800 mb-1">Nomor WhatsApp Aktif</label>
                <input id="registration-noHp" v-model="formData.noHp" type="tel" required
                  class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#14a38f] outline-none transition"
                  placeholder="08xxxxxxxxxx"><InputError :message="formData.errors.noHp" />
              </div>
            </div>

            <RegistrationDocumentRequirements :requirements="documentRequirements" />

            <div>
              <div class="mb-3"><p class="text-xs font-black uppercase tracking-[0.16em] text-teal-700">Bagian 2</p><label for="registration-dokumen" class="mt-1 block text-lg font-black text-slate-900">Paket Berkas Pendaftaran <span class="text-red-600">(Wajib)</span></label><p class="mt-1 text-sm leading-6 text-slate-600">Unggah satu file yang memuat proposal/profil usaha beserta dokumen pendukung yang tersedia.</p></div>
              <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg hover:border-teal-500 transition cursor-pointer relative bg-gray-50/50">
                <div class="space-y-1 text-center">
                  <svg class="mx-auto h-10 w-10 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                    <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                  <p class="text-sm text-gray-600"><span class="text-teal-700 font-black">Pilih paket berkas</span> atau tarik file ke sini</p>
                  <p class="text-xs text-gray-500"><strong>Format:</strong> PDF, Word, atau Excel · <strong>Maksimal:</strong> 10 MB</p>
                </div>
                <input id="registration-dokumen" type="file" required accept=".pdf,.doc,.docx,.xls,.xlsx" @change="handleFileUpload" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" />
              </div>
              <InputError :message="formData.errors.dokumen" /><p v-if="fileName" class="mt-2 rounded-xl bg-teal-50 p-3 text-sm text-teal-900 ring-1 ring-teal-200"><strong>Berkas dipilih:</strong> {{ fileName }}</p>
            </div>
          </div>

          <div class="pt-4">
            <button type="submit" :disabled="formData.processing" 
              class="w-full bg-[#14a38f] hover:bg-[#0b796a] text-white font-black py-4 px-4 rounded-xl shadow-lg transform transition active:scale-95 uppercase tracking-widest">
              {{ formData.processing ? 'Menyimpan...' : 'Daftar Sekarang' }}
            </button>
          </div>

        </form>
      </div>
    </div>
  </div>
</template>

