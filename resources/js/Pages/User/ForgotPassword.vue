<template>
  <div class="flex flex-col justify-center items-center min-h-screen">
    <Card class="container border max-w-100">
      <template #title>
        Forgot Password
      </template>
      <template #subtitle>
        Enter your email registered on our platform, and we will send you an OTP required for password reset. The OTP expires in 5 minutes.
      </template>
      <template #content>
        <form id="forgot-form" @submit.prevent="onSubmit" method="post">
          <div class="flex flex-col gap-2">
            <div class="flex flex-col">
                <label for="email">Email<span style="color: red;">*</span> </label>
                <InputText v-model="form.email" required />
            </div>
          </div>
        </form>
      </template>
      <template #footer>
        <Button class="w-full my-4" type="submit" form="forgot-form" label="Send OTP" />
      </template>
    </Card>
    <Link class="text-red py-4" @click="goBack()">Go Back</Link>
  </div>
</template>

<script setup>
import { useForm, Link } from '@inertiajs/vue3'

import Button from "primevue/button"
import Card from 'primevue/card'
import InputText from 'primevue/inputtext'


const form = useForm({
  email: '',
})

const onSubmit = () => {
  form.post('/action/password/submit-request')
}

const goBack = () => {
  window.history.back()
}
</script>
