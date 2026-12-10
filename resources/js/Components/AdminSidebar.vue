<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { onMounted, ref } from 'vue'

const props = defineProps({
  collapsed: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['update:collapsed'])
const page = usePage()

const groups = [
  {
    key: 'control',
    label: 'Pusat kendali',
    icon: '⌂',
    items: [
      { label: 'Ringkasan & Seleksi', route: 'admin.dashboard', active: 'admin.dashboard', icon: '⌂' },
    ],
  },
  {
    key: 'operations',
    label: 'Operasional',
    icon: '▦',
    items: [
      { label: 'Program & Pendaftaran', route: 'admin.kelola-program', active: 'admin.kelola-program', icon: '▦' },
      { label: 'Pengguna', route: 'admin.kelola-user', active: 'admin.kelola-user', icon: '♙' },
    ],
  },
  {
    key: 'tenant-development',
    label: 'Pembinaan tenant',
    icon: '◇',
    items: [
      { label: 'Monitoring Rutin', route: 'admin.monitoring.index', active: 'admin.monitoring.*', icon: '↗' },
      { label: 'Evaluasi Formal', route: 'admin.evaluations.index', active: 'admin.evaluations.*', icon: '▤' },
      { label: 'Pembelajaran Inkubasi', route: 'admin.learning.index', active: 'admin.learning.*', icon: '▧' },
    ],
  },
]

const groupStorageKey = 'inkubis-admin-sidebar-groups'
const expandedGroups = ref(
  Object.fromEntries(groups.map((group) => [group.key, group.items.some((item) => isItemActive(item))])),
)

function isItemActive(item) {
  return route().current(item.active)
    || (item.route === 'admin.dashboard' && route().current('admin.registrations.*'))
}

function persistGroups() {
  window.localStorage.setItem(groupStorageKey, JSON.stringify(expandedGroups.value))
}

function toggleGroup(group) {
  if (props.collapsed) {
    expandedGroups.value[group.key] = true
    persistGroups()
    emit('update:collapsed', false)
    return
  }

  expandedGroups.value[group.key] = !expandedGroups.value[group.key]
  persistGroups()
}

onMounted(() => {
  try {
    const savedGroups = JSON.parse(window.localStorage.getItem(groupStorageKey) || '{}')
    expandedGroups.value = {
      ...expandedGroups.value,
      ...savedGroups,
    }
  } catch {
    window.localStorage.removeItem(groupStorageKey)
  }

  const activeGroup = groups.find((group) => group.items.some((item) => isItemActive(item)))
  if (activeGroup) {
    expandedGroups.value[activeGroup.key] = true
  }
})
</script>

<template>
  <aside
    class="fixed inset-y-0 left-0 z-40 hidden flex-col border-r border-white/10 bg-brand-950 text-white shadow-2xl shadow-brand-950/20 transition-[width] duration-300 lg:flex"
    :class="collapsed ? 'w-20' : 'w-72'"
  >
    <div
      class="flex h-20 shrink-0 items-center border-b border-white/10"
      :class="collapsed ? 'justify-center px-3' : 'gap-3 px-5'"
    >
      <img
        src="/images/LOGO INBIS.png"
        alt="Logo INBIS"
        class="h-12 w-12 shrink-0 rounded-xl bg-white object-contain p-1 shadow-lg shadow-black/20"
      >
      <div v-if="!collapsed" class="min-w-0 flex-1">
        <p class="truncate font-black leading-tight">INBIS BDI Medan</p>
        <p class="mt-1 text-xs font-bold text-brand-200">Panel Super Admin</p>
      </div>
      <button
        type="button"
        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-brand-200 transition hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-industry-gold"
        :class="collapsed ? 'absolute left-[62px] top-6 border border-white/15 bg-brand-900 shadow-lg' : ''"
        :title="collapsed ? 'Buka sidebar' : 'Tutup sidebar'"
        :aria-label="collapsed ? 'Buka sidebar' : 'Tutup sidebar'"
        @click="emit('update:collapsed', !collapsed)"
      >
        <svg class="h-4 w-4 transition-transform" :class="collapsed ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2">
          <path d="m12.5 4.5-5 5.5 5 5.5" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
      </button>
    </div>

    <nav class="flex-1 overflow-y-auto overflow-x-hidden px-3 py-5">
      <section v-for="group in groups" :key="group.key" class="mb-4">
        <button
          type="button"
          class="flex w-full items-center rounded-xl text-left font-black uppercase tracking-[0.16em] text-brand-200/65 transition hover:bg-white/5 hover:text-white focus:outline-none focus:ring-2 focus:ring-industry-gold"
          :class="collapsed ? 'h-11 justify-center px-2' : 'gap-3 px-3 py-2 text-[10px]'"
          :title="collapsed ? group.label : undefined"
          :aria-expanded="!collapsed && expandedGroups[group.key]"
          :aria-controls="`admin-menu-${group.key}`"
          @click="toggleGroup(group)"
        >
          <span v-if="collapsed" class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/10 text-base text-brand-100">
            {{ group.icon }}
          </span>
          <template v-else>
            <span class="min-w-0 flex-1">{{ group.label }}</span>
            <svg
              class="h-4 w-4 shrink-0 transition-transform duration-200"
              :class="expandedGroups[group.key] ? 'rotate-180' : ''"
              viewBox="0 0 20 20"
              fill="currentColor"
            >
              <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
            </svg>
          </template>
        </button>

        <div
          v-show="!collapsed && expandedGroups[group.key]"
          :id="`admin-menu-${group.key}`"
          class="mt-1 space-y-1"
        >
          <Link
            v-for="item in group.items"
            :key="item.label"
            :href="route(item.route)"
            class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold transition focus:outline-none focus:ring-2 focus:ring-industry-gold"
            :class="isItemActive(item) ? 'bg-white text-brand-950 shadow-lg shadow-black/20' : 'text-brand-100/85 hover:bg-white/10 hover:text-white'"
          >
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/10 text-base">{{ item.icon }}</span>
            <span class="min-w-0 truncate">{{ item.label }}</span>
          </Link>
        </div>
      </section>
    </nav>

    <div class="shrink-0 border-t border-white/10 p-3">
      <div v-if="!collapsed" class="rounded-2xl bg-white/5 p-4">
        <p class="truncate text-sm font-black">{{ page.props.auth.user.name }}</p>
        <p class="mt-1 truncate text-xs text-brand-200">{{ page.props.auth.user.email }}</p>
        <div class="mt-3 flex gap-3 text-xs font-bold">
          <Link :href="route('profile.edit')" class="text-brand-200 hover:text-white">Profil</Link>
          <Link :href="route('logout')" method="post" as="button" class="text-rose-300 hover:text-rose-200">Keluar</Link>
        </div>
      </div>
      <Link
        v-else
        :href="route('profile.edit')"
        class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-white/10 text-sm font-black text-industry-gold transition hover:bg-white/15"
        title="Buka profil"
        aria-label="Buka profil"
      >
        {{ page.props.auth.user.name?.charAt(0)?.toUpperCase() }}
      </Link>
    </div>
  </aside>
</template>
