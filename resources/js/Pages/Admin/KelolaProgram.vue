<script setup>
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import { ref, computed } from 'vue';
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, useForm, router } from "@inertiajs/vue3";

const props = defineProps({
    programs: Array,
    jadwalPendaftaran: Array,
    stages: Array,
    staffUsers: Array,
})

const stats = computed(() => [
    {
        title: "Total program",
        value: props.programs.length.toString(),
        unit: "Program",
        icon: "M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z",
        color: "text-blue-600",
        bg: "bg-blue-50",
    },
    {
        title: "Total Tenant",
        value: props.programs.reduce((total, program) => total + (program.tenants?.length ?? 0), 0).toString(),
        unit: "UMKM",
        icon: "M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z",
        color: "text-orange-600",
        bg: "bg-orange-50",
    },
    {
        title: "Tenant Aktif",
        value: props.programs
              .filter(program => program.stage?.tahapan_inkubasi === 'Masa-Inkubasi')
              .reduce((total, program) => total + (program.tenants?.length ?? 0), 0)
              .toString(),
        unit: "Inkubasi",
        icon: "M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z",
        color: "text-emerald-600",
        bg: "bg-emerald-50",
    },
    {
        title: "Tenant Pasca-Inkubasi",
        value: props.programs
              .filter(program => program.stage?.tahapan_inkubasi === 'Pasca-Inkubasi')
              .reduce((total, program) => total + (program.tenants?.length ?? 0), 0)
              .toString(),
        unit: "Pasca Inkubasi",
        icon: "M4.26 10.147a60.436 60.436 0 0 0-.491 6.347A48.627 48.627 0 0 1 12 20.904a48.627 48.627 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.57 50.57 0 0 0-2.658-.813A59.905 59.905 0 0 1 12 3.493a59.902 59.902 0 0 1 10.499 5.258 50.55 50.55 0 0 0-2.658.813m-15.482 0A50.55 50.55 0 0 1 12 13.489a50.55 50.55 0 0 1 10.499-3.342",
        color: "text-purple-600",
        bg: "bg-purple-50",
    },
]);

const tahapStyle = (tahap) => {
  const base = 'px-3 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider ';
  switch (tahap) {
    case 'Pra-Kewirausahaan': return base + 'bg-blue-50 text-blue-600 border border-blue-100';
    case 'Pra-Inkubasi': return base + 'bg-indigo-50 text-indigo-600 border border-indigo-100';
    case 'Masa-Inkubasi': return base + 'bg-emerald-50 text-emerald-600 border border-emerald-100';
    case 'Pasca-Inkubasi': return base + 'bg-purple-50 text-purple-600 border border-purple-100';
    default: return base + 'bg-slate-50 text-slate-500 border border-slate-100';
  }
};

const tahapan = computed(() => props.stages.map(stage => ({ id: stage.id, nama: stage.tahapan_inkubasi })));

const isModalOpen = ref(false);
const openAddModal = () => {
  newProgram.clearErrors();
  isModalOpen.value = true;
};

const form = useForm({
  id: null,
  nama: '',
  deskripsi: '',
  tanggal: '',
  isPraKewirausahaan: false,
  idTahapan: null,
  namaTahapan: '',
  staffMembers: [],
});

const isRegisModalOpen = ref(false);
const isUpdate = ref(false);

const jadwalOpen = computed(() => {
    return props.jadwalPendaftaran.find(j => j.status === 'buka') || null;
});

const programCanRegis = computed(() => props.programs.filter(program => program.stage?.tahapan_inkubasi === 'Pra-Inkubasi'));

const regisForm = useForm({
    id: null,
    program_id: null,
    tanggal_buka: '',
    tanggal_tutup: '',
    status: '',
});

const openRegisModal = () => {
    regisForm.clearErrors();
    const data = jadwalOpen.value;

    regisForm.id = data ? data.id : null;
    regisForm.program_id = data ? data.inkubis_program_id : null;
    regisForm.nama_program = data ? data.inkubis?.nama_program : '';
    regisForm.tanggal_buka = data ? data.tanggal_buka?.replace(' ', 'T').slice(0, 16) : '';
    regisForm.tanggal_tutup = data ? data.tanggal_tutup?.replace(' ', 'T').slice(0, 16) : '';

    isUpdate.value = !!data;
    isRegisModalOpen.value = true;
};

const submitPendaftaran = () => {
    if (regisForm.processing) return;
    regisForm.status = 'buka';

    if (regisForm.id) {

        regisForm.put(route('admin.update-pendaftaran', regisForm.id), {
            onSuccess: () => {
                isRegisModalOpen.value = false;

            }
        });
    } else {

        
        regisForm.post(route('admin.add-pendaftaran'), {
            onSuccess: () => {
                isRegisModalOpen.value = false;

            }
        });
    }
};

const tutupPendaftaran = () => {
    if (regisForm.processing) return;
    if (!regisForm.id) return;

    regisForm.status = 'tutup';
    regisForm.put(route('admin.update-pendaftaran', regisForm.id), {
        onSuccess: () => {
            isRegisModalOpen.value = false;

        }
    });
};

const isViewModalOpen = ref(false);
const openViewModal = (program) => {
  form.clearErrors();
  form.id = program.id;
  form.tenants = program.tenants;
  form.nama = program.nama_program;
  form.deskripsi = program.deskripsi;
  form.tanggal = program.tanggal_penyelenggaraan?.substring(0, 10)
  form.isPraKewirausahaan = Boolean(program.pra_kewirausahaan);
  form.idTahapan = program.tahapan_inkubasi_id;
  form.namaTahapan = program.stage?.tahapan_inkubasi || '';
  form.staffMembers = program.staff_members || [];

  isViewModalOpen.value = true;
};

const isEditModalOpen = ref(false);
const openEditModal = (program) => {
  form.clearErrors();
  form.id = program.id;
  form.nama = program.nama_program;
  form.deskripsi = program.deskripsi;
  form.tanggal = program.tanggal_penyelenggaraan?.substring(0, 10)
  form.isPraKewirausahaan = Boolean(program.pra_kewirausahaan);
  form.idTahapan = program.tahapan_inkubasi_id;
  form.namaTahapan = program.stage?.tahapan_inkubasi || '';

  isEditModalOpen.value = true;

};

const updateProgram = () => {
    if (form.processing) return;

    if (!form.nama || !form.deskripsi || !form.tanggal) {
        for (const key of ['nama', 'deskripsi', 'tanggal']) {
            if (!form[key]) form.setError(key, 'Bagian ini wajib diisi.');
        }
        return;
    }

    form.patch(route('admin.update-program', form.id), {
        onSuccess: () => {
            isEditModalOpen.value = false;
            form.reset();
        },
        onError: (errors) => {
        },
        onFinish: () => {
        },
    });
};

const selectedProgram = ref(null);
const isDeleteModalOpen = ref(false);
const openDeleteModal = (program) => {
    selectedProgram.value = program;
    isDeleteModalOpen.value = true;
};

const confirmDelete = () => {
    if (form.processing) return;
    if (!selectedProgram.value) return;

    form.delete(route('admin.delete-program', selectedProgram.value.id), {
        onSuccess: () => {
            isDeleteModalOpen.value = false;
            selectedProgram.value = null;
        },
        onFinish: () => {
        },
    });
};



const newProgram = useForm({
    nama: '',
    deskripsi: '',
    tanggal: '',
    isPraKewirausahaan: false
});

const addProgram = () => {
    if (newProgram.processing) return;

    if (!newProgram.nama || !newProgram.deskripsi || !newProgram.tanggal) {
        for (const key of ['nama', 'deskripsi', 'tanggal']) {
            if (!newProgram[key]) newProgram.setError(key, 'Bagian ini wajib diisi.');
        }
        return;
    }

    newProgram.post(route('admin.add-program'), {
        onSuccess: () => {
            isModalOpen.value = false;
            newProgram.reset();
        },
        onError: (errors) => {
        },
        onFinish: () => {

        },
    });
};

const isStaffModalOpen = ref(false);
const assignmentProgram = ref(null);
const staffSearch = ref('');
const staffForm = useForm({ staff_ids: [] });
const filteredStaffUsers = computed(() => {
  const query = staffSearch.value.trim().toLowerCase();
  if (!query) return props.staffUsers;
  return props.staffUsers.filter(staff => `${staff.name} ${staff.email}`.toLowerCase().includes(query));
});

const openStaffModal = (program) => {
  assignmentProgram.value = program;
  staffForm.clearErrors();
  staffForm.staff_ids = (program.staff_members || []).map(staff => staff.id);
  staffSearch.value = '';
  isStaffModalOpen.value = true;
};

const updateStaffAssignment = () => {
  if (!assignmentProgram.value || staffForm.processing) return;
  staffForm.patch(route('admin.program.staff.update', assignmentProgram.value.id), {
    preserveScroll: true,
    onSuccess: () => {
      isStaffModalOpen.value = false;
      assignmentProgram.value = null;
    },
  });
};

</script>

<template>
  <Head title="Dashboard Admin" />
  <AuthenticatedLayout>
    <div class="p-8 bg-slate-50 min-h-screen">
      <div class="max-w-7xl mx-auto">
        
        
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 gap-4">
          <div>
              <h1 class="text-2xl font-bold text-slate-800">Manajemen Program</h1>
              <p class="text-slate-500 text-sm">Kelola program inkubasi dan akselerasi bisnis Anda.</p>
          </div>
          <div class="flex gap-3"> 
              <button 
                  @click="openRegisModal"
                  class="flex items-center justify-center bg-gradient-to-br from-indigo-600 to-violet-600 text-white px-6 py-2.5 rounded-xl font-bold shadow-md shadow-indigo-200 transition-all transform hover:shadow-lg active:scale-95"
              >
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                  Atur Waktu Pendaftaran
              </button>

              <button 
                  @click="openAddModal"
                  class="flex items-center justify-center bg-gradient-to-r from-teal-600 to-emerald-600 text-white px-6 py-2.5 rounded-xl font-bold shadow-lg shadow-emerald-100 transition-all transform active:scale-95"
              >
                  <span class="text-xl mr-2 leading-none">+</span>
                  Tambah Program Baru
              </button>
          </div>
      </div>

        
         

          
           

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
          <div
            v-for="(stat, index) in stats"
            :key="index"
            class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:shadow-md transition-all group"
          >
            <div class="flex justify-between items-start">
              <div>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
                  {{ stat.title }}
                </p>
                <h3 class="text-3xl font-bold text-slate-800 mt-1 group-hover:text-teal-600 transition-colors">
                  {{ stat.value }}
                </h3>
                <p class="text-[11px] font-medium text-slate-400 mt-1">
                  {{ stat.unit }}
                </p>
              </div>
              <div :class="['p-3 rounded-xl transition-colors', stat.bg]">
                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  fill="none"
                  viewBox="0 0 24 24"
                  stroke-width="2"
                  stroke="currentColor"
                  :class="['w-6 h-6', stat.color]"
                >
                  <path stroke-linecap="round" stroke-linejoin="round" :d="stat.icon" />
                </svg>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
          <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-white">
            <h2 class="font-bold text-slate-700">Daftar Program Inkubasi</h2>
            <div class="relative">
                <input 
                    type="text" 
                    placeholder="Cari program..." 
                    class="pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-teal-500 focus:border-teal-500 w-64 transition-all"
                />
                
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>
          </div>
          
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-slate-50/50 text-slate-500 text-[11px] uppercase tracking-[0.15em] font-bold">
                  <th class="px-8 py-4">Nama Program</th>
                  <th class="px-8 py-4 text-center">Total Tenant</th>
                  <th class="px-8 py-4">Staf Pendamping</th>
                  <th class="px-8 py-4 text-center">Tahapan</th>
                  <th class="px-8 py-4 text-center">Tahun</th>
                  <th class="px-8 py-4 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr v-for="program in programs" :key="program.id" class="hover:bg-slate-50/80 transition-colors group">
                  <td class="px-8 py-5">
                    <div class="font-bold text-slate-700 text-sm tracking-tight">{{ program.nama_program }}</div>
                  </td>
                  <td class="px-8 py-5 text-center">
                    <span class="text-sm font-semibold text-slate-600 bg-slate-100 px-2.5 py-1 rounded-lg">{{ program.tenants.length }}</span>
                  </td>
                  <td class="px-8 py-5">
                    <div v-if="program.staff_members?.length" class="flex flex-wrap items-center gap-1.5">
                      <span v-for="staff in program.staff_members.slice(0, 2)" :key="staff.id" class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">
                        {{ staff.name }}
                      </span>
                      <span v-if="program.staff_members.length > 2" class="text-xs font-bold text-slate-500">+{{ program.staff_members.length - 2 }}</span>
                    </div>
                    <span v-else class="text-xs font-medium text-amber-700">Belum ditugaskan</span>
                  </td>
                  <td class="px-8 py-5 text-center">
                    <span :class="tahapStyle(program.stage?.tahapan_inkubasi)">
                      {{ program.stage?.tahapan_inkubasi }}
                    </span>
                  </td>
                  <td class="px-8 py-5 text-center">
                    <span class="text-indigo-600 text-xs font-bold tracking-wider">{{ program.tanggal_penyelenggaraan.split('-')[0] }}</span>
                  </td>

                  
                  <td class="px-8 py-5 text-right">
                    <Link :href="route('admin.selection.index', program.id)" class="mr-1 inline-flex items-center rounded-lg bg-violet-50 px-3 py-2 text-xs font-bold text-violet-700 transition hover:bg-violet-100" title="Kelola seleksi dan hasil penilaian">
                      Seleksi
                    </Link>
                    <button @click="openStaffModal(program)" class="mr-1 inline-flex items-center gap-1.5 rounded-lg bg-indigo-50 px-3 py-2 text-xs font-bold text-indigo-700 transition hover:bg-indigo-100" title="Atur staf pendamping">
                      <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.205-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" /></svg>
                      Atur Staf
                    </button>
                    <button @click="openViewModal(program)" 
                            class="group p-2 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-all" 
                            title="View Detail">
                      <svg xmlns="http://www.w3.org/2000/svg" 
                          class="h-5 w-5" 
                          fill="none" 
                          viewBox="0 0 24 24" 
                          stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                      </svg>
                    </button>

                    
                    <button @click="openEditModal(program)" class="p-2 text-slate-400 hover:text-teal-600 hover:bg-teal-50 rounded-lg transition-all">
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                      </svg>
                    </button>

                    
                      <button 
                          @click="openDeleteModal(program)" 
                          class="text-red-600 font-bold hover:text-red-800 transition-colors"
                      >
                          <svg xmlns="http://www.w3.org/2000/svg" 
                              class="h-5 w-5" 
                              fill="none" 
                              viewBox="0 0 24 24" 
                              stroke="currentColor">
                              <path stroke-linecap="round" 
                                  stroke-linejoin="round" 
                                  stroke-width="2" 
                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7h6m2 0H7m3-3h4a1 1 0 011 1v2H9V5a1 1 0 011-1z" />
                          </svg>
                      </button>
                  </td>



                    
                     

                      
                      

                    
                      

                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  

<Modal :show="isModalOpen" :closeable="!newProgram.processing" @close="isModalOpen = false">
                
                
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md z-10 overflow-hidden">
                    <div class="px-6 py-4 border-b flex justify-between items-center">
                        <h2 class="text-xl font-bold text-slate-800">Tambah Program Baru</h2>
                    </div>

                    <div class="px-6 py-6 space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Program</label>
                            <input v-model="newProgram.nama" type="text" placeholder="Masukkan nama program"
                                class="w-full px-4 py-2 rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition-all"><InputError :message="newProgram.errors.nama" />
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Deskripsi</label>
                            <textarea v-model="newProgram.deskripsi" rows="3" placeholder="Jelaskan detail program..."
                                class="w-full px-4 py-2 rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition-all"></textarea><InputError :message="newProgram.errors.deskripsi" />
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Pelaksanaan</label>
                            <input v-model="newProgram.tanggal" type="date"
                                class="w-full px-4 py-2 rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition-all"><InputError :message="newProgram.errors.tanggal" />
                        </div>

                        <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-xl border border-dashed border-slate-300">
                            <input v-model="newProgram.isPraKewirausahaan" type="checkbox" id="praKewirausahaan"
                                class="w-5 h-5 text-indigo-600 border-slate-300 rounded focus:ring-indigo-500"><InputError :message="newProgram.errors.isPraKewirausahaan" />
                            <label for="praKewirausahaan" class="text-sm font-medium text-slate-700 cursor-pointer">
                                Apakah ada Pra-kewirausahaan?
                            </label>
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-slate-50 flex gap-3">
                        <button @click="isModalOpen = false" class="flex-1 py-2.5 font-bold text-slate-600 hover:text-slate-800 transition-colors">
                            Batal
                        </button>
                        <button @click="addProgram" :disabled="newProgram.processing" 
                            class="flex-1 py-2.5 bg-gradient-to-br from-indigo-600 to-violet-600 text-white font-bold rounded-xl hover:opacity-90 transition-opacity shadow-lg shadow-indigo-200">
                            {{ newProgram.processing ? 'Menyimpan...' : 'Simpan Program Baru' }}
                        </button>
                    </div>
                </div>
          </Modal>
<Modal :show="isRegisModalOpen" :closeable="!regisForm.processing" @close="isRegisModalOpen = false">
            
            
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md z-10 overflow-hidden border border-slate-100">
                <div class="px-6 py-4 border-b bg-blue-50/50 flex justify-between items-center">
                    <h2 class="text-lg font-bold text-slate-800">Buka Pendaftaran Pelatihan</h2>
                    <button @click="isRegisModalOpen = false" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>

                <div class="px-6 py-6 space-y-5">
                    <div>
                    <label class="block text-[12px] font-semibold text-slate-700 uppercase tracking-widest mb-1">
                        Pendaftaran Pelatihan Ditampilkan
                    </label>
                    <div class="relative">
                      
                      <template v-if="jadwalOpen">
                          <input 
                              type="text"
                              :value="jadwalOpen.inkubis.nama_program"
                              disabled
                              class="w-full px-4 py-3 border border-slate-200 rounded-xl font-semibold text-slate-500 bg-slate-100 cursor-not-allowed text-sm"
                          />
                      </template>

                      
                      <template v-else>
                          <select 
                              v-model="regisForm.program_id" 
                              class="w-full px-4 py-3 border border-slate-200 rounded-xl font-semibold text-slate-700 focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none appearance-none transition-all cursor-pointer text-sm"
                          >
                              <option :value="null" disabled>-- Pilih program yang akan dibuka --</option>
                              <option 
                                  v-for="program in programCanRegis" 
                                  :key="program.id" 
                                  :value="program.id"
                              >
                                  {{ program.nama_program }}
                              </option>
                          </select><InputError :message="regisForm.errors.program_id" />

                          <div class="absolute inset-y-0 right-0 flex items-center px-4 pointer-events-none">
                              <svg class="h-4 w-4 text-slate-400"></svg>
                          </div>
                      </template>

                  </div>
                </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Mulai Pendaftaran</label>
                            <input v-model="regisForm.tanggal_buka" type="datetime-local"
                                class="w-full px-4 py-2 rounded-xl border border-slate-200 focus:ring-2 focus:ring-orange-500 focus:outline-none text-sm transition-all"><InputError :message="regisForm.errors.tanggal_buka" />
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Tutup Pendaftaran</label>
                            <input v-model="regisForm.tanggal_tutup" type="datetime-local"
                                class="w-full px-4 py-2 rounded-xl border border-slate-200 focus:ring-2 focus:ring-orange-500 focus:outline-none text-sm transition-all"><InputError :message="regisForm.errors.tanggal_tutup" />
                        </div>
                    </div>
                    
                    <p class="text-[11px] text-slate-500 bg-blue-50 p-3 rounded-lg border border-blue-100">
                        <strong>Catatan:</strong> Waktu pendaftaran ini akan tampil secara otomatis di halaman landing page utama sebagai hitung mundur.
                    </p>
                </div>

                <div class="px-6 py-4 bg-slate-50 flex gap-3">
                  <template v-if="jadwalOpen">
                    
                      <button @click="tutupPendaftaran" :disabled="regisForm.processing"
                          class="flex-1 py-2.5 bg-gradient-to-br from-red-600 to-orange-600 text-white font-bold rounded-xl hover:opacity-90 transition-opacity shadow-lg shadow-indigo-200 disabled:opacity-50">
                          {{ regisForm.processing ? 'Memproses...' : 'Tutup Pendaftaran' }}
                      </button>
                      <button @click="submitPendaftaran" :disabled="regisForm.processing"
                          class="flex-1 py-2.5 bg-gradient-to-br from-indigo-600 to-violet-600 text-white font-bold rounded-xl hover:opacity-90 transition-opacity shadow-lg shadow-indigo-200 disabled:opacity-50">
                          {{ regisForm.processing ? 'Memproses...' : 'Update Pendaftaran' }}
                      </button>
                  </template>

                  <template v-else>
                    
                      <button @click="isRegisModalOpen = false" class="flex-1 py-2.5 font-bold text-slate-600 hover:text-slate-800 transition-colors">
                          Batal
                      </button>
                      <button @click="submitPendaftaran" :disabled="regisForm.processing"
                          class="flex-1 py-2.5 bg-gradient-to-br from-indigo-600 to-violet-600 text-white font-bold rounded-xl hover:opacity-90 transition-opacity shadow-lg shadow-indigo-200 disabled:opacity-50">
                          {{ regisForm.processing ? 'Memproses...' : 'Buka Pendaftaran' }}
                      </button>
                  </template>
                </div>
            </div>
          </Modal>
<Modal :show="isStaffModalOpen" max-width="lg" :closeable="!staffForm.processing" @close="isStaffModalOpen = false">
  <form @submit.prevent="updateStaffAssignment" class="overflow-hidden rounded-2xl bg-white">
    <div class="border-b border-slate-100 px-6 py-5">
      <p class="text-xs font-bold uppercase tracking-[0.16em] text-indigo-600">Penanggung jawab program</p>
      <h2 class="mt-1 text-xl font-black text-slate-900">Atur Staf Pendamping</h2>
      <p class="mt-1 text-sm text-slate-500">{{ assignmentProgram?.nama_program }}</p>
    </div>

    <div class="space-y-4 p-6">
      <div class="rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 text-sm leading-6 text-blue-900">
        Staf yang dipilih hanya dapat membuka tenant, tahapan, dan dokumen dari program ini.
      </div>

      <template v-if="staffUsers.length">
        <div class="relative">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg>
          <input v-model="staffSearch" type="search" placeholder="Cari nama atau email staf" class="w-full rounded-xl border-slate-200 py-3 pl-10 pr-4 text-sm" />
        </div>

        <div class="max-h-72 space-y-2 overflow-y-auto pr-1">
          <label v-for="staff in filteredStaffUsers" :key="staff.id" class="flex cursor-pointer items-center gap-3 rounded-xl border p-3 transition" :class="staffForm.staff_ids.includes(staff.id) ? 'border-indigo-300 bg-indigo-50' : 'border-slate-200 hover:border-slate-300'">
            <input v-model="staffForm.staff_ids" type="checkbox" :value="staff.id" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 font-black text-indigo-700">{{ staff.name.charAt(0).toUpperCase() }}</span>
            <span class="min-w-0"><span class="block truncate text-sm font-bold text-slate-800">{{ staff.name }}</span><span class="block truncate text-xs text-slate-500">{{ staff.email }}</span></span>
          </label>
          <p v-if="!filteredStaffUsers.length" class="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">Staf tidak ditemukan.</p>
        </div>
        <p class="text-xs font-semibold text-slate-500">{{ staffForm.staff_ids.length }} staf dipilih</p>
      </template>

      <div v-else class="rounded-2xl border border-dashed border-amber-300 bg-amber-50 p-5 text-sm text-amber-900">
        <p class="font-black">Belum ada akun Staf</p>
        <p class="mt-1 leading-6">Minta Super Admin membuat akun dengan role Staf melalui Manajemen Pengguna.</p>
      </div>
      <InputError :message="staffForm.errors.staff_ids || staffForm.errors['staff_ids.0']" />
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end">
      <button type="button" :disabled="staffForm.processing" @click="isStaffModalOpen = false" class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-bold text-slate-700">Batal</button>
      <button type="submit" :disabled="staffForm.processing || !staffUsers.length" class="rounded-xl bg-indigo-700 px-5 py-2.5 text-sm font-black text-white hover:bg-indigo-800 disabled:cursor-not-allowed disabled:opacity-50">{{ staffForm.processing ? 'Menyimpan...' : 'Simpan Penugasan' }}</button>
    </div>
  </form>
</Modal>
<Modal :show="isViewModalOpen" :closeable="!form.processing" @close="isViewModalOpen = false">
                        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                          
                          <div @click="isViewModalOpen = false" class="fixed inset-0 bg-slate-500 bg-opacity-75 transition-opacity"></div>

                          <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                          <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                            
                            <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                              <h3 class="text-lg font-bold text-slate-800" id="modal-title">Detail Program</h3>
                              <button @click="isViewModalOpen = false" class="text-slate-400 hover:text-slate-600 transition-colors">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                              </button>
                            </div>

                            <div class="px-6 py-6 space-y-4">
                              <div>
                                <label class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Nama Program</label>
                                <p class="text-slate-700 font-medium mt-1">{{ form.nama }}</p>
                              </div>

                              <div class="grid grid-cols-2 gap-4">
                                <div>
                                  <label class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Tanggal Penyelenggaraan</label>
                                  <p class="text-slate-700 mt-1">{{ form.tanggal || '-' }}</p>
                                </div>
                                <div>
                                  <label class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Tahapan</label>
                                  <div class="mt-1">
                                    <span class="px-2 py-1 text-xs font-medium bg-blue-50 text-blue-700 rounded-md border border-blue-100">
                                      {{ form.namaTahapan }}
                                    </span>
                                  </div>
                                </div>
                              </div>

                              <div>
                                <label class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Deskripsi</label>
                                <p class="text-slate-600 text-sm mt-1 leading-relaxed bg-slate-50 p-3 rounded-lg border border-slate-100 italic">
                                  "{{ form.deskripsi || 'Tidak ada deskripsi' }}"
                                </p>
                              </div>

                              <div>
                                <label class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Tenants Terdaftar ({{ form.tenants?.length || 0 }})</label>
                                <div class="mt-2 flex flex-wrap gap-2">
                                  <template v-if="form.tenants && form.tenants.length > 0">
                                    <span v-for="tenant in form.tenants" :key="tenant.id" 
                                      class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-teal-50 text-teal-700 border border-teal-100">
                                      <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd" />
                                      </svg>
                                      {{ tenant.nama_tenant }} </span>
                                  </template>
                                  <p v-else class="text-sm text-slate-400 italic">Belum ada tenant</p>
                                </div>
                              </div>

                              <div>
                                <label class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Staf Pendamping ({{ form.staffMembers?.length || 0 }})</label>
                                <div class="mt-2 flex flex-wrap gap-2">
                                  <span v-for="staff in form.staffMembers" :key="staff.id" class="inline-flex items-center rounded-full border border-indigo-100 bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700">{{ staff.name }}</span>
                                  <p v-if="!form.staffMembers?.length" class="text-sm italic text-amber-600">Belum ada staf yang ditugaskan</p>
                                </div>
                              </div>

                              <div class="flex items-center space-x-2 pt-2">
                                  <div :class="form.isPraKewirausahaan ? 'bg-green-500' : 'bg-slate-300'" class="w-2 h-2 rounded-full"></div>
                                  <span class="text-sm text-slate-600">Status Pra-Kewirausahaan: <strong>{{ form.isPraKewirausahaan ? 'Ya' : 'Tidak' }}</strong></span>
                              </div>
                            </div>

                            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 text-right">
                              <button @click="isViewModalOpen = false" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 rounded-lg hover:bg-slate-50 font-medium transition-all shadow-sm">
                                Tutup
                              </button>
                            </div>
                          </div>
                        </div>
                      </Modal>
<Modal :show="isEditModalOpen" :closeable="!form.processing" @close="isEditModalOpen = false">
                          
                          
                          <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md z-10 overflow-hidden">
                              <div class="px-6 py-4 border-b flex justify-between items-center">
                                  <h2 class="text-xl font-bold text-slate-800">Edit Program</h2>
                              </div>

                              <div class="px-6 py-6 space-y-4">
                                  <div>
                                      <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Program</label>
                                      <input v-model="form.nama" type="text"
                                          class="w-full px-4 py-2 rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition-all"><InputError :message="form.errors.nama" />
                                  </div>

                                  <div>
                                      <label class="block text-sm font-semibold text-slate-700 mb-1">Deskripsi</label>
                                      <textarea v-model="form.deskripsi" rows="3" placeholder="Jelaskan detail program..."
                                          class="w-full px-4 py-2 rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition-all"></textarea><InputError :message="form.errors.deskripsi" />
                                  </div>

                                  <div>
                                      <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Pelaksanaan</label>
                                      <input v-model="form.tanggal" type="date"
                                          class="w-full px-4 py-2 rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition-all"><InputError :message="form.errors.tanggal" />
                                  </div>

                                  <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-xl border border-dashed border-slate-300">
                                      <input v-model="form.isPraKewirausahaan" type="checkbox" id="praKewirausahaan"
                                          class="w-5 h-5 text-indigo-600 border-slate-300 rounded focus:ring-indigo-500"><InputError :message="form.errors.isPraKewirausahaan" />
                                      <label for="praKewirausahaan" class="text-sm font-medium text-slate-700 cursor-pointer">
                                          Apakah ada Pra-kewirausahaan?
                                      </label>
                                  </div>

                                  <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">TAHAP PROGRAM</label>
                                    <select v-model="form.idTahapan" class="w-full p-3 bg-slate-50 border-2 border-slate-100 rounded-xl">
                                        <option value="" disabled>-- Pilih Tahapan Program --</option>
                                        <option v-for="tahap in tahapan" :key="tahap.id" :value="tahap.id">{{ tahap.nama }}</option>
                                    </select><InputError :message="form.errors.idTahapan" />
                                  </div>
                              </div>

                              <div class="px-6 py-4 bg-slate-50 flex gap-3">
                                  <button @click="isEditModalOpen = false" class="flex-1 py-2.5 font-bold text-slate-600 hover:text-slate-800 transition-colors">
                                      Batal
                                  </button>
                                  <button @click="updateProgram" :disabled="form.processing" 
                                      class="flex-1 py-2.5 bg-gradient-to-br from-indigo-600 to-violet-600 text-white font-bold rounded-xl hover:opacity-90 transition-opacity shadow-lg shadow-indigo-200">
                                      {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                                  </button>
                              </div>
                          </div>
                      </Modal>
<ConfirmDialog :show="isDeleteModalOpen" title="Hapus program?" :message="`Program ${selectedProgram?.nama_program || ''} akan dihapus. Program yang memiliki data peserta tidak dapat dihapus.`" action="Hapus Program" :processing="form.processing" @close="isDeleteModalOpen = false" @confirm="confirmDelete"><InputError :message="form.errors.program" /></ConfirmDialog>
</AuthenticatedLayout>
</template>

