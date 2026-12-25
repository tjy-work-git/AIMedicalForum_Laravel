<template>
  <div class="flex flex-col justify-center items-center min-h-screen">
    <Card class="container border max-w-100">
      <template #title>
        Two-Factor Authentication
      </template>
      <template #subtitle>
        You have enabled two-factor authentication. Please enter the OTP sent to your email. The OTP will expire in 5 minutes. Check your spam folder if you don't receive it.
      </template>
      <template #content>
        <form id="otp-form" @submit.prevent="onSubmit" method="post">
          <div class="flex flex-col gap-2">
            <div class="flex flex-col">
              <InputText v-model="form.otp" maxlength="6" required />
            </div>
          </div>
        </form>
      </template>
      <template #footer>
        <Button class="w-full my-4" type="submit" form="otp-form" label="Submit" />
        <div class="flex justify-between">
          <Link @click="onRequest">Regenerate OTP</Link>
        </div>
      </template>
    </Card>
    <Link class="text-red py-4" @click="goBack()">Go Back</Link>
  </div>
</template>

<script setup>
import { useForm, Link, router } from '@inertiajs/vue3'

import Button from "primevue/button"
import Card from 'primevue/card'
import InputText from 'primevue/inputtext'


const form = useForm({
  otp: '',
})

const onSubmit = () => {
  form.post('/action/authenticate')
}

const onRequest = () => {
  router.post('/action/request-otp', {
    request: 'login'
  })
}

const goBack = () => {
  window.history.back()
}
</script>
