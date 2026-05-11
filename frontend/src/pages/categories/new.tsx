// ** React Imports
import { useState } from 'react'

// ** Next Imports
import Link from 'next/link'
import { useRouter } from 'next/router'

// ** MUI Imports
import Card from '@mui/material/Card'
import Grid from '@mui/material/Grid'
import Button from '@mui/material/Button'
import TextField from '@mui/material/TextField'
import Typography from '@mui/material/Typography'
import CardHeader from '@mui/material/CardHeader'
import CardContent from '@mui/material/CardContent'

// ** Third Party Imports
import * as yup from 'yup'
import { useForm, Controller } from 'react-hook-form'
import { yupResolver } from '@hookform/resolvers/yup'
import toast from 'react-hot-toast'

// ** API
import { categoriesApi, CostaoApiError } from 'src/lib/costao-api'

const schema = yup.object().shape({
  nome_categoria: yup.string().required('Informe o nome').max(150, 'Máximo 150 caracteres')
})

type FormData = yup.InferType<typeof schema>

const CategoryNew = () => {
  const router = useRouter()
  const [submitting, setSubmitting] = useState(false)

  const {
    control,
    handleSubmit,
    formState: { errors }
  } = useForm<FormData>({
    resolver: yupResolver(schema),
    defaultValues: { nome_categoria: '' }
  })

  const onSubmit = async (data: FormData) => {
    setSubmitting(true)
    try {
      await categoriesApi.create({ nome_categoria: data.nome_categoria.trim() })
      toast.success('Categoria criada.')
      await router.push('/categories/')
    } catch (e) {
      if (e instanceof CostaoApiError && e.validation) {
        const first = Object.values(e.validation)[0]?.[0]
        toast.error(first ?? e.message)
      } else {
        const msg = e instanceof CostaoApiError ? e.message : 'Erro ao salvar.'
        toast.error(msg)
      }
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <Grid container spacing={6}>
      <Grid item xs={12} md={8} lg={6}>
        <Card>
          <CardHeader title='Nova categoria' />
          <CardContent>
            <form onSubmit={handleSubmit(onSubmit)}>
              <Controller
                name='nome_categoria'
                control={control}
                render={({ field }) => (
                  <TextField
                    {...field}
                    fullWidth
                    label='Nome da categoria'
                    error={Boolean(errors.nome_categoria)}
                    helperText={errors.nome_categoria?.message}
                    sx={{ mb: 4 }}
                  />
                )}
              />
              <Typography variant='body2' color='text.secondary' sx={{ mb: 4 }}>
                Cadastro conforme o case Costão do Santinho (campo <code>nome_categoria</code>, até 150 caracteres).
              </Typography>
              <Button type='submit' variant='contained' disabled={submitting} sx={{ mr: 2 }}>
                Salvar
              </Button>
              <Button component={Link} href='/categories/' variant='outlined' disabled={submitting}>
                Voltar
              </Button>
            </form>
          </CardContent>
        </Card>
      </Grid>
    </Grid>
  )
}

export default CategoryNew
