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
import MenuItem from '@mui/material/MenuItem'
import FormControl from '@mui/material/FormControl'
import InputLabel from '@mui/material/InputLabel'
import Select from '@mui/material/Select'
import FormHelperText from '@mui/material/FormHelperText'

// ** Third Party Imports
import * as yup from 'yup'
import { useForm, Controller } from 'react-hook-form'
import { yupResolver } from '@hookform/resolvers/yup'
import toast from 'react-hot-toast'

// ** API
import { categoriesApi, productsApi, CostaoApiError } from 'src/lib/costao-api'
import type { Category } from 'src/types/costao'

const schema = yup.object().shape({
  id_categoria_produto: yup.number().required('Selecione a categoria').min(1),
  nome_produto: yup.string().required('Informe o nome').max(150, 'Máximo 150 caracteres'),
  valor_produto: yup
    .number()
    .typeError('Informe um valor numérico')
    .required('Informe o valor')
    .min(0, 'Valor deve ser ≥ 0')
})

type FormData = yup.InferType<typeof schema>

const ProductNew = () => {
  const router = useRouter()
  const [categories, setCategories] = useState<Category[]>([])
  const [loadingCats, setLoadingCats] = useState(true)
  const [submitting, setSubmitting] = useState(false)

  const {
    control,
    handleSubmit,
    formState: { errors }
  } = useForm<FormData>({
    resolver: yupResolver(schema),
    defaultValues: {
      id_categoria_produto: 0,
      nome_produto: '',
      valor_produto: undefined
    }
  })

  useEffect(() => {
    const run = async () => {
      setLoadingCats(true)
      try {
        const list = await categoriesApi.listAll()
        setCategories(list)
      } catch (e) {
        const msg = e instanceof CostaoApiError ? e.message : 'Erro ao carregar categorias.'
        toast.error(msg)
      } finally {
        setLoadingCats(false)
      }
    }
    void run()
  }, [])

  const onSubmit = async (data: FormData) => {
    setSubmitting(true)
    try {
      await productsApi.create({
        id_categoria_produto: data.id_categoria_produto,
        nome_produto: data.nome_produto.trim(),
        valor_produto: Number(data.valor_produto)
      })
      toast.success('Produto criado.')
      await router.push('/products/')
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
          <CardHeader title='Novo produto' />
          <CardContent>
            {loadingCats ? (
              <Typography>Carregando categorias…</Typography>
            ) : categories.length === 0 ? (
              <Typography sx={{ mb: 2 }} color='error'>
                Cadastre ao menos uma categoria antes de criar produtos.
              </Typography>
            ) : null}
            <form onSubmit={handleSubmit(onSubmit)}>
              <FormControl fullWidth sx={{ mb: 4 }} error={Boolean(errors.id_categoria_produto)}>
                <InputLabel id='cat-label'>Categoria</InputLabel>
                <Controller
                  name='id_categoria_produto'
                  control={control}
                  render={({ field }) => (
                    <Select
                      labelId='cat-label'
                      label='Categoria'
                      value={field.value || ''}
                      onChange={e => field.onChange(Number(e.target.value))}
                    >
                      <MenuItem value={0}>
                        <em>Selecione…</em>
                      </MenuItem>
                      {categories.map(c => (
                        <MenuItem key={c.id_categoria_planejamento} value={c.id_categoria_planejamento}>
                          {c.nome_categoria}
                        </MenuItem>
                      ))}
                    </Select>
                  )}
                />
                {errors.id_categoria_produto && (
                  <FormHelperText>{errors.id_categoria_produto.message}</FormHelperText>
                )}
              </FormControl>

              <Controller
                name='nome_produto'
                control={control}
                render={({ field }) => (
                  <TextField
                    {...field}
                    fullWidth
                    label='Nome do produto'
                    error={Boolean(errors.nome_produto)}
                    helperText={errors.nome_produto?.message}
                    sx={{ mb: 4 }}
                  />
                )}
              />

              <Controller
                name='valor_produto'
                control={control}
                render={({ field }) => (
                  <TextField
                    {...field}
                    fullWidth
                    type='number'
                    inputProps={{ step: '0.01', min: 0 }}
                    label='Valor (R$)'
                    error={Boolean(errors.valor_produto)}
                    helperText={errors.valor_produto?.message}
                    sx={{ mb: 4 }}
                    value={field.value ?? ''}
                    onChange={e => field.onChange(e.target.value === '' ? undefined : Number(e.target.value))}
                  />
                )}
              />

              <Button
                type='submit'
                variant='contained'
                disabled={submitting || categories.length === 0}
                sx={{ mr: 2 }}
              >
                Salvar
              </Button>
              <Button component={Link} href='/products/' variant='outlined' disabled={submitting}>
                Voltar
              </Button>
            </form>
          </CardContent>
        </Card>
      </Grid>
    </Grid>
  )
}

export default ProductNew
