<template>
  <div class="flex flex-col justify-center items-center min-h-screen">
    <Card class="container border max-w-100">
      <template #title>
        Password Reset
      </template>
      <template #subtitle>
        Enter your OTP send to your email, and change your password here.
      </template>
      <template #content>
        <form id="reset-form" @submit.prevent="onSubmit" method="post">
            <div class="flex flex-col gap-2">
                <div class="flex flex-col">
                    <label for="otp">One Time Password<span style="color: red;">*</span> </label>
                    <InputText v-model="form.otp" required />
                </div>

                <div class="flex flex-col">
                    <label for="password">New Password<span style="color: red;">*</span> </label>
                    <InputText v-model="form.password" type="password" required />
                </div>
                <div class="flex flex-col">
                    <label for="password_c">Confirm Password<span style="color: red;">*</span> </label>
                    <InputText v-model="form.password_c" type="password" required />
                </div>
            </div>
        </form>
      </template>
      <template #footer>
        <Button class="w-full my-4" type="submit" form="reset-form" label="Change Password" />
        <div class="flex justify-between">
          <Link @click="onRequest">Regenerate OTP</Link>
        </div>
      </template>
    </Card>
    <Link class="text-red py-4" href="/user/login">Cancel</Link>
  </div>
</template>

<script setup>
import { useForm, Link, router } from '@inertiajs/vue3'

import Button from "primevue/button"
import Card from 'primevue/card'
import InputText from 'primevue/inputtext'


const form = useForm({
  otp: '',
  password: '',
  password_c: '',
})

const onSubmit = () => {
  form.post('/action/password/reset')
}

const onRequest = () => {
  router.post('/action/request-otp', {
    request: 'forgot-password'
  })
}
</script>
