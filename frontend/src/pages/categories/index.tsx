// ** React Imports
import { useEffect, useState, MouseEvent } from 'react'

// ** Next Imports
import Link from 'next/link'

// ** MUI Imports
import Card from '@mui/material/Card'
import Grid from '@mui/material/Grid'
import Button from '@mui/material/Button'
import Typography from '@mui/material/Typography'
import CardHeader from '@mui/material/CardHeader'
import CardContent from '@mui/material/CardContent'
import Table from '@mui/material/Table'
import TableRow from '@mui/material/TableRow'
import TableHead from '@mui/material/TableHead'
import TableBody from '@mui/material/TableBody'
import TableCell from '@mui/material/TableCell'
import TablePagination from '@mui/material/TablePagination'
import IconButton from '@mui/material/IconButton'
import TextField from '@mui/material/TextField'
import InputAdornment from '@mui/material/InputAdornment'
import Dialog from '@mui/material/Dialog'
import DialogTitle from '@mui/material/DialogTitle'
import DialogContent from '@mui/material/DialogContent'
import DialogContentText from '@mui/material/DialogContentText'
import DialogActions from '@mui/material/DialogActions'

// ** Icon Imports
import Icon from 'src/@core/components/icon'

// ** Third Party Imports
import toast from 'react-hot-toast'

// ** API
import { categoriesApi, CostaoApiError } from 'src/lib/costao-api'
import type { Category } from 'src/types/costao'

const DEFAULT_PER_PAGE = 10
const PER_PAGE_OPTIONS = [5, 10, 25, 50, 100]

const CategoriesList = () => {
  const [rows, setRows] = useState<Category[]>([])
  const [total, setTotal] = useState(0)
  const [page, setPage] = useState(0)
  const [perPage, setPerPage] = useState(DEFAULT_PER_PAGE)
  const [search, setSearch] = useState('')
  const [appliedSearch, setAppliedSearch] = useState('')
  const [loading, setLoading] = useState(true)
  const [deleteId, setDeleteId] = useState<number | null>(null)

  const load = async (nextPage = page, nextPerPage = perPage, term = appliedSearch) => {
    setLoading(true)
    try {
      const result = await categoriesApi.paginate({
        page: nextPage + 1,
        perPage: nextPerPage,
        search: term.trim() || undefined
      })
      setRows(result.items)
      setTotal(result.total)
    } catch (e) {
      const msg = e instanceof CostaoApiError ? e.message : 'Não foi possível carregar categorias.'
      toast.error(msg)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    void load(page, perPage, appliedSearch)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [page, perPage, appliedSearch])

  const onSearch = () => {
    setPage(0)
    setAppliedSearch(search)
  }

  const confirmDelete = async () => {
    if (deleteId === null) return
    try {
      await categoriesApi.remove(deleteId)
      toast.success('Categoria excluída.')
      setDeleteId(null)
      void load(page, perPage, appliedSearch)
    } catch (e) {
      const msg = e instanceof CostaoApiError ? e.message : 'Não foi possível excluir.'
      toast.error(msg)
    }
  }

  const isFiltering = appliedSearch.trim() !== ''
  const emptyMessage = isFiltering
    ? 'Nenhuma categoria encontrada para esse filtro.'
    : 'Nenhuma categoria cadastrada.'

  return (
    <Grid container spacing={6}>
      <Grid item xs={12}>
        <Card>
          <CardHeader
            title='Categorias de produto'
            action={
              <Button component={Link} href='/categories/new/' variant='contained' startIcon={<Icon icon='bx:plus' />}>
                Nova categoria
              </Button>
            }
          />
          <CardContent>
            <Grid container spacing={2} sx={{ mb: 4 }} alignItems='center'>
              <Grid item xs={12} sm={8} md={6}>
                <TextField
                  fullWidth
                  size='small'
                  label='Buscar por nome da categoria'
                  value={search}
                  onChange={e => setSearch(e.target.value)}
                  onKeyDown={e => e.key === 'Enter' && onSearch()}
                  InputProps={{
                    endAdornment: (
                      <InputAdornment position='end'>
                        <IconButton onClick={onSearch} edge='end' aria-label='buscar'>
                          <Icon icon='bx:search' />
                        </IconButton>
                      </InputAdornment>
                    )
                  }}
                />
              </Grid>
            </Grid>

            {loading ? (
              <Typography>Carregando…</Typography>
            ) : rows.length === 0 ? (
              <Typography color='text.secondary'>{emptyMessage}</Typography>
            ) : (
              <>
                <Table>
                  <TableHead>
                    <TableRow>
                      <TableCell>ID</TableCell>
                      <TableCell>Nome</TableCell>
                      <TableCell align='right'>Ações</TableCell>
                    </TableRow>
                  </TableHead>
                  <TableBody>
                    {rows.map(row => (
                      <TableRow key={row.id_categoria_planejamento} hover>
                        <TableCell>{row.id_categoria_planejamento}</TableCell>
                        <TableCell>{row.nome_categoria}</TableCell>
                        <TableCell align='right'>
                          <IconButton
                            component={Link}
                            href={`/categories/${row.id_categoria_planejamento}/edit/`}
                            color='primary'
                            onClick={(e: MouseEvent) => e.stopPropagation()}
                          >
                            <Icon icon='bx:pencil' />
                          </IconButton>
                          <IconButton color='error' onClick={() => setDeleteId(row.id_categoria_planejamento)}>
                            <Icon icon='bx:trash' />
                          </IconButton>
                        </TableCell>
                      </TableRow>
                    ))}
                  </TableBody>
                </Table>

                <TablePagination
                  component='div'
                  count={total}
                  page={page}
                  onPageChange={(_e, newPage) => setPage(newPage)}
                  rowsPerPage={perPage}
                  onRowsPerPageChange={e => {
                    setPerPage(parseInt(e.target.value, 10))
                    setPage(0)
                  }}
                  rowsPerPageOptions={PER_PAGE_OPTIONS}
                  labelRowsPerPage='Por página'
                  labelDisplayedRows={({ from, to, count }) => `${from}–${to} de ${count}`}
                />
              </>
            )}
          </CardContent>
        </Card>
      </Grid>

      <Dialog open={deleteId !== null} onClose={() => setDeleteId(null)}>
        <DialogTitle>Excluir categoria?</DialogTitle>
        <DialogContent>
          <DialogContentText>Esta ação não pode ser desfeita. Produtos vinculados podem impedir a exclusão.</DialogContentText>
        </DialogContent>
        <DialogActions>
          <Button onClick={() => setDeleteId(null)}>Cancelar</Button>
          <Button color='error' variant='contained' onClick={() => void confirmDelete()}>
            Excluir
          </Button>
        </DialogActions>
      </Dialog>
    </Grid>
  )
}

export default CategoriesList
