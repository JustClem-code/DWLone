<template>
  <div class="flex flex-col gap-8">

    <StatsHeader title="Vans processing" notice="You can see the vans overview" actionTitle="Action on vans"
      @actionClick="sidePanelRef?.toggleSidePanel()" :statistics="pickingStats" />

    <RoadsList v-if="allRoads" :roads="allRoads" />
    <div v-else-if="errorGetAllRoads">Error: {{ errorGetAllRoads }}</div>
    <div v-else>Loading...</div>

    <SidePanel ref="sidePanelRef" title="Action on vans" notice="You can perform actions on vans"
      :isLoading="globalLoading">
      <div class="flex flex-col gap-2 mb-8">

        <RadioForm :options="automaticOptions" v-model="selected" :isLoading="globalLoading"
          @submitForm="submitAutomaticForm" :sidePanelRef="sidePanelRef" />

      </div>

    </SidePanel>

  </div>
</template>

<script setup>
import { ref, computed, provide, watch } from 'vue';

import { useFetch, usePostFetch } from '../../composables/fetch.js'
import { useNotification } from '../../composables/eventBus.js'
import { dashboardStore } from '../../composables/dashboardStore.js';

import SidePanel from '../UI/SidePanel.vue';
import StatsHeader from './StatsHeader.vue';
import RoadsList from './RoadsList.vue';
import RadioForm from '../UI/RadioForm.vue';

const { notifier } = useNotification()

const { allRoads, errorGetAllRoads, updateDashboardData } = dashboardStore();

const selected = ref(null)

const sidePanelRef = ref(null)

const globalLoading = ref(null)

const allRoadsNumber = computed(() => {
  return allRoads.value ? allRoads.value.length : 0
})

const allRoadsWithDeliveryPerson = computed(() => {
  return allRoads.value ? allRoads.value.filter(r => r.deliveryPerson).length : 0
})

const allRoadsWithoutDeliveryPerson = computed(() => {
  return allRoads.value ? allRoads.value.filter(r => !r.deliveryPerson).length : 0
})

// bags in road in van

const pickingStats = computed(() => [
  { 'title': 'Number of roads', 'number': `${allRoadsNumber.value}` },
  { 'title': 'In progress', 'number': `${allRoadsWithDeliveryPerson.value}` },
  { 'title': 'Picking progress', 'number': `0` },
])


const automaticOptions = computed(() => [
  { 'value': 'Assign delivery persons', 'notice': 'Assign delivery persons', 'number': '', 'disabled': allRoadsNumber.value === 0 },
  /* { 'value': 'Delete', 'notice': 'Delete all road parts', 'number': `${allRoadsNumber.value}`, 'disabled': allRoadsNumber.value === 0 },
  { 'value': 'Automatic picking', 'notice': 'Automatically pick all road parts', 'number': `${allRoadPartsWithoutUser.value}`, 'disabled': allRoadPartsWithoutUser.value === 0 },
  { 'value': 'Hard reset', 'notice': 'Reset all road parts', 'number': `${allRoadPartsWithUser.value}`, 'disabled': allRoadPartsWithUser.value === 0 }, */
])

const submitAutomaticForm = () => {
  const actions = {
    'Assign delivery persons': () => assignDeliveryPersons(),
    'Automatic loading': () => automatingLoading(),
    'Hard reset': () => hardResetLoading(),
  }

  const run = actions[selected.value]

  if (!run) {
    console.log('error');
    return;
  }

  run();
}

const assignDeliveryPersons = async () => {
  globalLoading.value = true;

  const { data, error } = await usePostFetch(`/assignDeliveryPersons`)

  if (error.value) {
    setTimeout(() => {
      notifier('error', 'Picking', `Error assigning delivery persons`)
      globalLoading.value = false;
    }, 1000);
  }

  if (data.value) {
    setTimeout(() => {
      globalLoading.value = false;
    }, 500);
    setTimeout(() => {
      updateDashboardData(data);
      notifier('success', 'Yard Van', `${allRoadsNumber.value} delivery persons assigned`)
      sidePanelRef.value?.toggleSidePanel()
    }, 1000);
  }
}

// TODO: Create in php
const automatingLoading = async () => {

  globalLoading.value = true

  const { data, error } = await usePostFetch('/automatingloading')

  if (error.value) {
    notifier('error', 'Automatic loading', 'An error occurred')
    return
  }

  if (data.value) {
    updateDashboardData(data);
    notifier('success', 'Automatic loading', 'Loading is finished!!!')
    globalLoading.value = false
    sidePanelRef.value?.toggleSidePanel()
  }
}

// TODO: Create in php
const hardResetLoading = async () => {
  globalLoading.value = true;

  const { data, error } = await usePostFetch(`/hardResetLoading`)

  if (error.value) {
    setTimeout(() => {
      notifier('error', 'Automatic loading', `Error hard reseting`)
      globalLoading.value = false;
    }, 1000);
  }

  if (data.value) {
    setTimeout(() => {
      globalLoading.value = false;
    }, 500);
    setTimeout(() => {
      updateDashboardData(data);
      notifier('success', 'Automatic loading', `All roads reseted`)
      sidePanelRef.value?.toggleSidePanel()
    }, 1000);
  }
}

const updateRoads = (road) => {
  const index = allRoads.value.findIndex(item => item.id === road.id);

  if (index !== -1) {
    allRoads.value.splice(index, 1, road);
  }

}

// TODO: Create in php
const resetRoad = async (road) => {
  globalLoading.value = true;

  const { data, error } = await usePostFetch(`/resetRoad/${road.id}`)

  if (error.value) {
    setTimeout(() => {
      notifier('error', 'Automatic loading', `${error.value}`)
      globalLoading.value = false;
    }, 1000);
  }

  if (data.value) {
    setTimeout(() => {
      globalLoading.value = false;
    }, 500);
    setTimeout(() => {
      updateRoads(data.value)
      notifier('success', 'Automatic loading', `The road (Id: ${road.id}) is reseted`)
    }, 1000);
  }
}

provide('vansProcessing', { resetRoad, globalLoading })

watch(
  () => allRoads,
  (val) => {
    console.log('allRoads watch:', val);
  },
  { immediate: true, deep: true }
);

</script>
