<template>
  <ul role="list" class="divide-y divide-gray-200 dark:divide-gray-700/90">
    <li v-for="road in roads" :key=road.id @click="setCurrentRoad(road)"
      class="flex items-center justify-between py-4">
      <div>
        <div class="flex items-center gap-4 text-base font-semibold">
          <p>{{ road.road }} #{{ road.number }}</p>
          <BadgeComponent :type="badgeType(road)" :title="badgeTitle(road)" size="sm" />
        </div>
        <!-- <p class="text-sm font-light text-gray-800 dark:text-gray-400">{{ road.truckName }}</p> -->
      </div>
      <div class="flex items-center gap-2">
        <MinimalToggleMenu :items="menuItems" @select="(item) => handleMenuAction(item, actions)" />
      </div>
    </li>
  </ul>

  <DialogComponentSlot ref="infoDialogRef" :hasCloseCross="true">
    <!-- Create Road Info -->
    <RoadPartInfo :currentRoad="currentRoad" />
  </DialogComponentSlot>
  <DialogComponentSlot ref="confirmResetDialogRef">
    <ConfirmationComponent question="Are you sure to reset ?" @confirm="resetItem"
      @cancel="confirmResetDialogRef?.closeDialog()" />
  </DialogComponentSlot>
</template>

<script setup>
import { inject, ref, computed } from 'vue'
import { useLogic } from '../../composables/useLogic.js'

import BadgeComponent from '../UI/BadgeComponent.vue';
import MinimalToggleMenu from '../UI/MinimalToggleMenu.vue';
import DialogComponentSlot from '../UI/Modals/DialogComponentSlot.vue';
import ConfirmationComponent from '../UI/Modals/ConfirmationComponent.vue';

// Create RoadInfo
import RoadPartInfo from '../DashboardComponents/RoadPartInfo.vue';

const { handleMenuAction } = useLogic()

// create resetRoad from VansProcessing.vue
const { resetRoadpart, globalLoading } = inject('pickingProcessing')

const props = defineProps({
  roads: Array,
})

const currentRoad = ref(null)

const infoDialogRef = ref(null);

const confirmResetDialogRef = ref(null);

const menuItems = computed(() => [
  {
    label: 'Reset',
    action: 'confirmResetItem',
    isDisabled:
      globalLoading.value || !currentRoad.value?.userName
  },
  {
    label: 'Infos',
    action: 'openInfos',
  },
])

const badgeType = (road) => {
  if (!road.userName) {
    return 'danger'
  }

  // Change
  return road.stagged ? 'valid' : 'warning'
}

const badgeTitle = (road) => {
  if (!road.userName) {
    return 'waiting'
  }
 // Change
  return road.stagged ? 'stagged' : 'pending'
}

const setCurrentRoad = (road) => {
  currentRoad.value = road
}

const resetItem = () => {
  resetRoad(currentRoad.value, true)
  confirmResetDialogRef.value?.closeDialog()
}
const confirmResetItem = () => confirmResetDialogRef.value?.openDialog()
const openInfos = () => {
  infoDialogRef.value?.openDialog()
}

const actions = { confirmResetItem, openInfos }

</script>
