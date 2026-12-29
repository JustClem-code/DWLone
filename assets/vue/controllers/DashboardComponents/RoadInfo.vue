<template>
  <InformationComponent :informations="roadInfos" />
</template>

<script setup>
import { computed } from 'vue';
import InformationComponent from '../UI/Modals/InformationComponent.vue';
import { formattedDateFr } from '../../composables/dateFormat.js'

const props = defineProps({
  currentRoad: Object,
})

const roadInfos = computed(() => {
  return {
    title: "Road informations",
    datas: [
      // Change
      { 'Id': props.currentRoad?.id ?? 'No id' },
      { 'Name': `${props.currentRoad?.road} # ${props.currentRoad?.number}` },
      { 'User name': props.currentRoad?.userName ?? 'no user' },
      { 'Number of bags': props.currentRoad?.bags.length ?? '0' },
      { 'picking started at': formattedDateFr(props.currentRoad?.pickingStartedAt) ?? '0' },
      { 'picking duration seconds': props.currentRoad?.pickingDurationSeconds ?? '0' },
    ]
  }
})

</script>
