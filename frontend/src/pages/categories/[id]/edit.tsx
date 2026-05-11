// ** React Imports
import { useEffect, useState } from 'react'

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

const CategoryEdit = () => {
  const router = useRouter()
  const { id } = router.query
  const numericId = id ? Number(Array.isArray(id) ? id[0] : id) : NaN

  const [loading, setLoading] = useState(true)
  const [submitting, setSubmitting] = useState(false)

  const {
    control,
    handleSubmit,
    reset,
    formState: { errors }
  } = useForm<FormData>({
    resolver: yupResolver(schema),
    defaultValues: { nome_categoria: '' }
  })

  useEffect(() => {
    if (!router.isReady || Number.isNaN(numericId)) return

    const run = async () => {
      setLoading(true)
      try {
        const row = await categoriesApi.get(numericId)
        reset({ nome_categoria: row.nome_categoria })
      } catch (e) {
        const msg = e instanceof CostaoApiError ? e.message : 'Categoria não encontrada.'
        toast.error(msg)
        await router.replace('/categories/')
      } finally {
        setLoading(false)
      }
    }

    void run()
  }, [router.isReady, numericId, reset, router])

  const onSubmit = async (data: FormData) => {
    if (Number.isNaN(numericId)) return
    setSubmitting(true)
    try {
      await categoriesApi.update(numericId, { nome_categoria: data.nome_categoria.trim() })
      toast.success('Categoria atualizada.')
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

  if (!router.isReady || loading) {
    return (
      <Grid container spacing={6}>
        <Grid item xs={12}>
          <Typography>Carregando…</Typography>
        </Grid>
      </Grid>
    )
  }

  return (
    <Grid container spacing={6}>
      <Grid item xs={12} md={8} lg={6}>
        <Card>
          <CardHeader title='Editar categoria' />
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

export default CategoryEdit
